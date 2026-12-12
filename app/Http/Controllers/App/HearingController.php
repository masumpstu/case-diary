<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\HearingRequest;
use App\Http\Requests\HearingResultRequest;
use App\Models\Hearing;
use App\Models\LegalCase;
use App\Services\HearingService;
use Illuminate\Http\Request;

class HearingController extends Controller
{
    public const TABS = ['upcoming', 'pending', 'today', 'tomorrow', 'previous'];

    public function __construct(protected HearingService $service)
    {
    }

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'today';
        $query = Hearing::query()->with(['legalCase.client', 'legalCase.court']);
        match ($tab) {
            'upcoming' => $query->scheduled()->whereDate('hearing_date', '>=', today())->orderBy('hearing_date'),
            'pending' => $query->updatePending()->orderByDesc('hearing_date'),
            'today' => $query->whereDate('hearing_date', today())->where('status', '!=', 'cancelled')->orderBy('hearing_time'),
            'tomorrow' => $query->scheduled()->whereDate('hearing_date', today()->addDay())->orderBy('hearing_time'),
            'previous' => $query->where('status', 'done')->orderByDesc('hearing_date'),
        };
        if ($request->filled('court_id')) {
            $query->whereHas('legalCase', fn ($c) => $c->where('court_id', $request->integer('court_id')));
        }
        if ($request->filled('date')) {
            $query->whereDate('hearing_date', $request->query('date'));
        }
        $hearings = $query->paginate(25)->withQueryString();
        $counts = [
            'upcoming' => Hearing::scheduled()->whereDate('hearing_date', '>=', today())->count(),
            'pending' => Hearing::updatePending()->count(),
            'today' => Hearing::whereDate('hearing_date', today())->where('status', '!=', 'cancelled')->count(),
            'tomorrow' => Hearing::scheduled()->whereDate('hearing_date', today()->addDay())->count(),
            'previous' => Hearing::where('status', 'done')->count(),
        ];

        return view('app.hearings.index', compact('hearings', 'tab', 'counts'));
    }

    public function create(Request $request)
    {
        $case = $request->filled('case_id') ? LegalCase::findOrFail($request->integer('case_id')) : null;

        return view('app.hearings.form', ['hearing' => new Hearing(['hearing_date' => $request->query('date')]), 'case' => $case]);
    }

    public function store(HearingRequest $request)
    {
        $case = LegalCase::findOrFail($request->integer('legal_case_id'));
        $this->service->create($case, $request->validated());

        return redirect()->route('cases.show', $case)->with('success', __('Hearing added. Client reminders are scheduled.'));
    }

    public function edit(Hearing $hearing)
    {
        return view('app.hearings.form', ['hearing' => $hearing, 'case' => $hearing->legalCase]);
    }

    public function update(HearingRequest $request, Hearing $hearing)
    {
        $this->service->update($hearing, $request->validated());

        return redirect()->route('cases.show', $hearing->legal_case_id)->with('success', __('Hearing updated.'));
    }

    public function resultForm(Hearing $hearing)
    {
        $hearing->load('legalCase.client', 'legalCase.court');

        return view('app.hearings.result', compact('hearing'));
    }

    public function saveResult(HearingResultRequest $request, Hearing $hearing)
    {
        $next = $this->service->saveResult($hearing, $request->validated() + ['notify_client' => $request->boolean('notify_client')]);
        $msg = $next ? __('Result saved. Next hearing created and reminders scheduled.') : __('Result saved.');

        return redirect($request->input('redirect') ?: route('hearings.index', ['tab' => 'pending']))->with('success', $msg);
    }

    public function destroy(Hearing $hearing)
    {
        $caseId = $hearing->legal_case_id;
        $this->service->delete($hearing);

        return redirect()->route('cases.show', $caseId)->with('success', __('Hearing deleted.'));
    }
}
