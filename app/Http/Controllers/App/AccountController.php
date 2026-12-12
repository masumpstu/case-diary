<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Services\PdfService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->toDateString());
        $payments = Payment::with('legalCase', 'client')->whereBetween('paid_at', [$from, $to])->latest('paid_at')->latest('id')->get();
        $expenses = Expense::with('legalCase')->whereBetween('spent_at', [$from, $to])->latest('spent_at')->get();

        return view('app.accounts.index', compact('payments', 'expenses', 'from', 'to'));
    }

    public function dues(Request $request)
    {
        $cases = LegalCase::with('client')->where('agreed_fee', '>', 0)->withSum('payments', 'amount')->get()
            ->map(function ($c) {
                $c->due = max(0, (float) $c->agreed_fee - (float) $c->payments_sum_amount);

                return $c;
            })
            ->filter(fn ($c) => $c->due > 0)
            ->sortByDesc('due')
            ->values();

        return view('app.accounts.dues', ['cases' => $cases, 'total' => $cases->sum('due')]);
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'legal_case_id' => ['required', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:250'],
        ]);
        $case = LegalCase::findOrFail($data['legal_case_id']);
        $payment = Payment::create($data + ['client_id' => $case->client_id, 'received_by' => $request->user()->id]);
        $case->logEvent('payment', __('Payment received').': '.money($payment->amount), $payment->receipt_no, $payment->paid_at);

        return back()->with('success', __('Payment saved. Receipt no').': '.$payment->receipt_no)->with('receipt_url', route('payments.receipt', $payment));
    }

    public function receipt(Request $request, Payment $payment, PdfService $pdf)
    {
        $payment->load('legalCase.court', 'client', 'receiver');
        $chamber = Tenant::get();
        if ($request->query('format') === 'pdf') {
            return $pdf->view('app.accounts.receipt', compact('payment', 'chamber'), 'receipt-'.$payment->receipt_no.'.pdf');
        }

        return view('app.accounts.receipt', compact('payment', 'chamber'));
    }

    public function destroyPayment(Payment $payment)
    {
        $payment->delete();

        return back()->with('success', __('Deleted.'));
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'legal_case_id' => ['nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
            'category' => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999'],
            'spent_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:250'],
        ]);
        Expense::create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', __('Expense saved.'));
    }

    public function destroyExpense(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', __('Deleted.'));
    }
}
