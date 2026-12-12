<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\CaseRequest;
use App\Models\Client;
use App\Models\CourtUsage;
use App\Models\DraftTemplate;
use App\Models\LegalCase;
use App\Models\MessageLog;
use App\Models\User;
use App\Services\HearingService;
use App\Services\PdfService;
use App\Services\SpreadsheetService;
use App\Support\Bangla;
use App\Support\Tenant;
use Illuminate\Http\Request;

class CaseController extends Controller
{
    public function __construct(protected HearingService $hearings)
    {
    }

    protected function filtered(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return LegalCase::query()
            ->with(['client', 'court'])
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->query('status')))
            ->when($request->filled('client_id'), fn ($w) => $w->where('client_id', $request->integer('client_id')))
            ->when($request->filled('court_id'), fn ($w) => $w->where('court_id', $request->integer('court_id')))
            ->when($request->filled('hearing_date'), fn ($w) => $w->whereHas('hearings', fn ($h) => $h->whereDate('hearing_date', $request->query('hearing_date'))))
            ->when($q !== '', function ($w) use ($q) {
                $en = Bangla::toEn($q);
                $w->where(fn ($s) => $s->where('case_no', 'like', "%{$q}%")
                    ->orWhere('case_no', 'like', "%{$en}%")
                    ->orWhere('case_type', 'like', "%{$q}%")
                    ->orWhere('first_party', 'like', "%{$q}%")
                    ->orWhere('second_party', 'like', "%{$q}%")
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('mobile', 'like', "%{$en}%")));
            })
            ->orderByRaw('next_hearing_date is null')
            ->orderBy('next_hearing_date')
            ->latest('id');
    }

    public function index(Request $request)
    {
        $cases = $this->filtered($request)->paginate(20)->withQueryString();
        $counts = LegalCase::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $client = $request->filled('client_id') ? Client::find($request->integer('client_id')) : null;

        return view('app.cases.index', compact('cases', 'counts', 'client'));
    }

    public function printList(Request $request, PdfService $pdf, SpreadsheetService $sheet)
    {
        $cases = $this->filtered($request)->limit(2000)->get();
        $title = __('Case list').($request->filled('status') ? ' — '.__(LegalCase::STATUSES[$request->query('status')] ?? '') : '');
        if ($request->query('format') === 'xlsx') {
            return $sheet->download('cases.xlsx', [__('Case No'), __('Case Type'), __('Court'), __('Client'), __('Mobile'), __('Parties'), __('Status'), __('Next hearing')],
                $cases->map(fn ($c) => [$c->case_no, $c->case_type, $c->courtLabel(), $c->client?->name, $c->client?->mobile, $c->partiesLabel(), $c->statusLabel(), $c->next_hearing_date?->format('d/m/Y')]));
        }
        if ($request->query('format') === 'pdf') {
            return $pdf->view('app.cases.print', compact('cases', 'title'), 'cases.pdf', 'L');
        }

        return view('app.cases.print', compact('cases', 'title'));
    }

    public function create(Request $request)
    {
        $case = new LegalCase(['status' => 'running', 'client_id' => $request->integer('client_id') ?: null]);

        return view('app.cases.form', $this->formData($case));
    }

    protected function formData(LegalCase $case): array
    {
        return [
            'case' => $case,
            'client' => $case->client_id ? Client::find($case->client_id) : null,
            'team' => User::where('chamber_id', Tenant::id())->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    public function store(CaseRequest $request)
    {
        $chamber = Tenant::get();
        if (! $chamber->canAddCase()) {
            return back()->withInput()->with('error', __('Case limit of your package has been reached. Please upgrade.'));
        }
        $case = LegalCase::create($request->payload());
        CourtUsage::touchCourt($case->court_id);
        $case->logEvent('created', __('Case created'), $case->description, $case->filing_date ?? now());
        if ($request->filled('first_hearing_date')) {
            $this->hearings->create($case, ['hearing_date' => $request->input('first_hearing_date'), 'purpose' => $request->input('first_hearing_purpose')]);
        }

        return redirect()->route('cases.show', $case)->with('success', __('Case saved.'));
    }

    public function show(LegalCase $case)
    {
        $case->load(['client', 'court', 'assignee', 'hearings.updater', 'events.user', 'documents.latestVersion', 'payments', 'expenses']);
        $messages = MessageLog::where('legal_case_id', $case->id)->latest()->limit(20)->get();
        $templates = DraftTemplate::orderBy('name')->get();
        $drafts = \App\Models\Draft::where('legal_case_id', $case->id)->latest()->get();

        return view('app.cases.show', compact('case', 'messages', 'templates', 'drafts'));
    }

    public function edit(LegalCase $case)
    {
        return view('app.cases.form', $this->formData($case));
    }

    public function update(CaseRequest $request, LegalCase $case)
    {
        $oldStatus = $case->status;
        $oldStatusLabel = $case->statusLabel();
        $case->update($request->payload());
        if ($case->wasChanged('court_id')) {
            CourtUsage::touchCourt($case->court_id);
        }
        if ($oldStatus !== $case->status) {
            $case->logEvent('status', __('Status changed').': '.$oldStatusLabel.' → '.$case->statusLabel());
        }

        return redirect()->route('cases.show', $case)->with('success', __('Case updated.'));
    }

    public function destroy(LegalCase $case)
    {
        foreach ($case->hearings()->where('status', 'scheduled')->get() as $h) {
            $this->hearings->cancel($h);
        }
        $case->delete();

        return redirect()->route('cases.index')->with('success', __('Case deleted.'));
    }

    public function addNote(Request $request, LegalCase $case)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'body' => ['nullable', 'string', 'max:5000'], 'event_date' => ['nullable', 'date']]);
        $case->logEvent('note', $data['title'], $data['body'] ?? null, $data['event_date'] ?? now());

        return back()->with('success', __('Note added to timeline.'));
    }
}
