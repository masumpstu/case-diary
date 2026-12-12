@php
    $isPdf = isset($pdf) && $pdf;
    $case = $payment->legalCase;
    $logo = $chamber?->logo ? public_upload_url($chamber->logo) : null;
@endphp
@if (! $isPdf)<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Money receipt') }} {{ $payment->receipt_no }}</title><style>@include('partials.theme-css') body{font-family:var(--f-body);padding:16px;color:#111;background:#f5f5f4} .sheet{max-width:720px;margin:0 auto;background:#fff;padding:28px;border-radius:12px} @media print{body{background:#fff;padding:0}.sheet{padding:0}.no-print{display:none}}</style></head><body><div class="sheet">@endif
<style>
    .r-head { text-align: center; border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 12px; }
    .r-head h1 { margin: 0; font-size: 20pt; }
    .r-title { text-align: center; font-size: 14pt; margin: 6px 0 14px; letter-spacing: 1px; }
    table.r { width: 100%; border-collapse: collapse; font-size: 12pt; }
    table.r td { padding: 7px 4px; border-bottom: 1px dotted #999; vertical-align: top; }
    table.r td.k { width: 34%; color: #555; }
    .amount { font-size: 18pt; font-weight: bold; }
    .sign { margin-top: 50px; width: 100%; }
    .sign td { width: 50%; padding-top: 4px; }
    .sign .line { border-top: 1px solid #333; display: inline-block; padding-top: 4px; min-width: 180px; text-align: center; }
</style>
<div class="r-head">
    @if ($logo && ! $isPdf)<img src="{{ $logo }}" alt="" style="height:56px;margin-bottom:6px">@endif
    <h1>{{ $chamber?->name }}</h1>
    <div>{{ $chamber?->owner_name }}@if ($chamber?->bar_association), {{ $chamber->bar_association }}@endif</div>
    <div>{{ $chamber?->address }}@if ($chamber?->phone) · {{ num($chamber->phone) }}@endif</div>
</div>
<div class="r-title">{{ __('MONEY RECEIPT') }}</div>
<table class="r">
    <tr><td class="k">{{ __('Receipt no') }}</td><td><b>{{ $payment->receipt_no }}</b></td></tr>
    <tr><td class="k">{{ __('Date') }}</td><td>{{ bdate($payment->paid_at) }}</td></tr>
    <tr><td class="k">{{ __('Received from') }}</td><td>{{ $payment->client?->name }} @if ($payment->client?->mobile)({{ num($payment->client->mobile) }})@endif</td></tr>
    @if ($case)
    <tr><td class="k">{{ __('Case No') }}</td><td>{{ $case->case_no }}@if ($case->case_type) · {{ $case->case_type }}@endif</td></tr>
    <tr><td class="k">{{ __('Court') }}</td><td>{{ $case->courtLabel() }}</td></tr>
    @endif
    <tr><td class="k">{{ __('Payment method') }}</td><td>{{ __(\App\Models\Payment::METHODS[$payment->method] ?? $payment->method) }}</td></tr>
    @if ($payment->note)<tr><td class="k">{{ __('Note') }}</td><td>{{ $payment->note }}</td></tr>@endif
    <tr><td class="k">{{ __('Amount') }}</td><td class="amount">{{ money($payment->amount) }}</td></tr>
</table>
<table class="sign">
    <tr>
        <td><span class="line">{{ __('Client signature') }}</span></td>
        <td style="text-align:right"><span class="line">{{ $payment->receiver?->name ?? __('Received by') }}</span></td>
    </tr>
</table>
@if (! $isPdf)
    <p class="no-print" style="text-align:center;margin-top:24px">
        <button onclick="window.print()" style="padding:8px 18px">{{ __('Print') }}</button>
        <a href="{{ (isset($portal) && $portal) ? route('portal.receipt', [$payment, 'format' => 'pdf']) : route('payments.receipt', [$payment, 'format' => 'pdf']) }}" style="margin-left:8px">PDF</a>
    </p>
</div></body></html>
@endif
