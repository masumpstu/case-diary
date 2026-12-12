<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Court;
use App\Models\Expense;
use App\Models\Hearing;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Services\PdfService;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(protected PdfService $pdf, protected SpreadsheetService $sheet)
    {
    }

    public function index()
    {
        return view('app.reports.index');
    }

    /**
     * Render a report as HTML, PDF or Excel.
     *
     * @param  array<string, array<int, array<int, mixed>>>  $groups  group label => rows
     */
    protected function output(Request $request, string $slug, string $title, string $subtitle, array $headings, array $groups, array $summary = [], string $orientation = 'L')
    {
        $format = $request->query('format');
        if ($format === 'xlsx') {
            $rows = [];
            foreach ($groups as $group => $groupRows) {
                foreach ($groupRows as $row) {
                    $rows[] = $group !== '' ? array_merge([$group], $row) : $row;
                }
            }
            $hasGroups = collect(array_keys($groups))->filter(fn ($g) => $g !== '')->isNotEmpty();

            return $this->sheet->download($slug.'.xlsx', $hasGroups ? array_merge([__('Group')], $headings) : $headings, $rows);
        }
        $data = compact('title', 'subtitle', 'headings', 'groups', 'summary');
        if ($format === 'pdf') {
            return $this->pdf->view('app.reports.print', $data, $slug.'.pdf', $orientation);
        }

        return view($format === 'print' ? 'app.reports.print' : 'app.reports.table', $data);
    }

    public function causeList(Request $request)
    {
        $date = $request->query('date', today()->addDay()->toDateString());
        $hearings = Hearing::with('legalCase.client', 'legalCase.court')
            ->whereDate('hearing_date', $date)->where('status', '!=', 'cancelled')
            ->get()
            ->sortBy(fn ($h) => $h->legalCase?->courtLabel().'|'.$h->hearing_time);
        $groups = [];
        $i = 0;
        foreach ($hearings->groupBy(fn ($h) => $h->legalCase?->courtLabel() ?: __('Court not set')) as $court => $items) {
            foreach ($items as $h) {
                $c = $h->legalCase;
                $groups[$court][] = [num(++$i), $c?->case_no, $c?->case_type, $c?->partiesLabel(), $c?->client?->name.' ('.num($c?->client?->mobile).')', $h->purpose, $h->hearing_time ? num($h->hearing_time) : '', ''];
            }
        }

        return $this->output($request, 'cause-list-'.$date, __('Cause list'), bdate($date, true), [__('#'), __('Case No'), __('Case Type'), __('Parties'), __('Client'), __('Purpose'), __('Time'), __('Remarks')], $groups, [__('Total') => num($hearings->count())]);
    }

    public function byCourt(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->endOfMonth()->toDateString());
        $hearings = Hearing::with('legalCase.client', 'legalCase.court')
            ->whereBetween('hearing_date', [$from, $to])
            ->when($request->filled('court_id'), fn ($q) => $q->whereHas('legalCase', fn ($c) => $c->where('court_id', $request->integer('court_id'))))
            ->orderBy('hearing_date')->get();
        $groups = [];
        foreach ($hearings->groupBy(fn ($h) => $h->legalCase?->courtLabel() ?: __('Court not set')) as $court => $items) {
            foreach ($items as $h) {
                $groups[$court.' ('.num($items->count()).')'][] = [bdate($h->hearing_date), $h->legalCase?->case_no, $h->legalCase?->client?->name, $h->purpose, $h->status === 'done' ? $h->result : __(ucfirst($h->colorStatus()))];
            }
        }
        $court = $request->filled('court_id') ? Court::find($request->integer('court_id')) : null;

        return $this->output($request, 'hearings-by-court', __('Hearings by court'), bdate($from).' — '.bdate($to).($court ? ' · '.$court->label() : ''), [__('Date'), __('Case No'), __('Client'), __('Purpose'), __('Result / status')], $groups, [__('Total hearings') => num($hearings->count())]);
    }

    public function byStatus(Request $request)
    {
        $cases = LegalCase::with('client', 'court')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('status')->orderBy('case_no')->get();
        $groups = [];
        foreach ($cases->groupBy(fn ($c) => $c->statusLabel()) as $status => $items) {
            foreach ($items as $c) {
                $groups[$status.' ('.num($items->count()).')'][] = [$c->case_no, $c->case_type, $c->courtLabel(), $c->client?->name, bdate($c->filing_date), bdate($c->next_hearing_date)];
            }
        }

        return $this->output($request, 'cases-by-status', __('Cases by status'), bdate(today()), [__('Case No'), __('Case Type'), __('Court'), __('Client'), __('Filing date'), __('Next hearing')], $groups, [__('Total cases') => num($cases->count())]);
    }

    public function clients(Request $request)
    {
        $paid = Payment::selectRaw('client_id, SUM(amount) as paid')->groupBy('client_id')->pluck('paid', 'client_id');
        $clients = Client::withCount(['cases', 'cases as running_count' => fn ($q) => $q->where('status', 'running')])
            ->withSum('cases', 'agreed_fee')->orderBy('name')->get();
        $rows = [];
        $totals = ['fee' => 0, 'paid' => 0];
        foreach ($clients as $c) {
            $fee = (float) $c->cases_sum_agreed_fee;
            $p = (float) ($paid[$c->id] ?? 0);
            $totals['fee'] += $fee;
            $totals['paid'] += $p;
            $rows[] = [$c->name, num($c->mobile), num($c->cases_count), num($c->running_count), money($fee), money($p), money(max(0, $fee - $p))];
        }

        return $this->output($request, 'client-report', __('Client-wise report'), bdate(today()), [__('Client'), __('Mobile'), __('Cases'), __('Running'), __('Agreed fee'), __('Paid'), __('Due')], ['' => $rows], [
            __('Total fee') => money($totals['fee']), __('Total paid') => money($totals['paid']), __('Total due') => money(max(0, $totals['fee'] - $totals['paid'])),
        ]);
    }

    public function income(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->toDateString());
        $payments = Payment::with('legalCase', 'client')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();
        $expenses = Expense::with('legalCase')->whereBetween('spent_at', [$from, $to])->orderBy('spent_at')->get();
        $groups = [];
        foreach ($payments as $p) {
            $groups[__('Income')][] = [bdate($p->paid_at), $p->receipt_no, $p->legalCase?->case_no, $p->client?->name, __(Payment::METHODS[$p->method] ?? $p->method), money($p->amount)];
        }
        foreach ($expenses as $e) {
            $groups[__('Expenses')][] = [bdate($e->spent_at), '', $e->legalCase?->case_no, __(Expense::CATEGORIES[$e->category] ?? $e->category), $e->note, money($e->amount)];
        }
        $in = (float) $payments->sum('amount');
        $out = (float) $expenses->sum('amount');

        return $this->output($request, 'income-report', __('Income report'), bdate($from).' — '.bdate($to), [__('Date'), __('Receipt'), __('Case No'), __('Client / category'), __('Method / note'), __('Amount')], $groups, [
            __('Total income') => money($in), __('Total expenses') => money($out), __('Net') => money($in - $out),
        ]);
    }
}
