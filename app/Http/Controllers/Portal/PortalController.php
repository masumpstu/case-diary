<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Services\PdfService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalController extends Controller
{
    protected function client()
    {
        return Auth::guard('client')->user();
    }

    public function dashboard()
    {
        $client = $this->client();
        $cases = $client->cases()->with('court')->latest()->get();
        $caseIds = $cases->pluck('id');
        $hearings = \App\Models\Hearing::whereIn('legal_case_id', $caseIds)->where('status', 'scheduled')
            ->whereDate('hearing_date', '>=', today())->with('legalCase')->orderBy('hearing_date')->limit(10)->get();
        $payments = Payment::where(fn ($q) => $q->where('client_id', $client->id)->orWhereIn('legal_case_id', $caseIds))->latest('paid_at')->get();
        $documents = Document::where('shared_with_client', true)->where(fn ($q) => $q->where('client_id', $client->id)->orWhereIn('legal_case_id', $caseIds))->latest()->get();

        return view('portal.dashboard', [
            'client' => $client, 'chamber' => Tenant::get(), 'cases' => $cases, 'hearings' => $hearings,
            'payments' => $payments, 'documents' => $documents,
            'agreed' => $cases->sum('agreed_fee'), 'paid' => $payments->sum('amount'),
        ]);
    }

    public function case(LegalCase $case)
    {
        abort_unless($case->client_id === $this->client()->id, 404);
        $case->load(['court', 'hearings' => fn ($q) => $q->orderByDesc('hearing_date'), 'payments']);
        $documents = $case->documents()->where('shared_with_client', true)->latest()->get();

        return view('portal.case', ['case' => $case, 'documents' => $documents, 'chamber' => Tenant::get()]);
    }

    public function document(Document $document)
    {
        $client = $this->client();
        abort_unless($document->shared_with_client && ($document->client_id === $client->id || $document->legalCase?->client_id === $client->id), 404);

        return redirect()->away($document->signedUrl());
    }

    public function receipt(Request $request, Payment $payment, PdfService $pdf)
    {
        $client = $this->client();
        abort_unless($payment->client_id === $client->id || $payment->legalCase?->client_id === $client->id, 404);
        $payment->load('legalCase.court', 'client', 'receiver');
        $chamber = Tenant::get();
        if ($request->query('format') === 'pdf') {
            return $pdf->view('app.accounts.receipt', compact('payment', 'chamber'), 'receipt-'.$payment->receipt_no.'.pdf');
        }

        return view('app.accounts.receipt', compact('payment', 'chamber') + ['portal' => true]);
    }
}
