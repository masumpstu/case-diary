@php $isPdf = isset($pdf) && $pdf; @endphp
@if (! $isPdf)<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><title>{{ $title }}</title><style>@include('partials.theme-css') body{font-family:var(--f-body);padding:20px;color:#111} @media print{.no-print{display:none}}</style></head><body>@endif
<style>
    table.list { width: 100%; border-collapse: collapse; font-size: 11pt; }
    table.list th, table.list td { border: 1px solid #999; padding: 5px 6px; text-align: left; vertical-align: top; }
    table.list th { background: #eee; }
    h2 { text-align: center; margin: 0 0 4px; }
    .sub { text-align: center; color: #555; margin-bottom: 10px; }
</style>
<h2>{{ chamber()?->name }}</h2>
<div class="sub">{{ $title }} · {{ bdate(today()) }}</div>
<table class="list">
    <thead><tr><th>#</th><th>{{ __('Case No') }}</th><th>{{ __('Court') }}</th><th>{{ __('Client') }}</th><th>{{ __('Parties') }}</th><th>{{ __('Status') }}</th><th>{{ __('Next hearing') }}</th></tr></thead>
    <tbody>
    @foreach ($cases as $i => $c)
        <tr><td>{{ num($i + 1) }}</td><td>{{ $c->case_no }}<br><small>{{ $c->case_type }}</small></td><td>{{ $c->courtLabel() }}</td><td>{{ $c->client?->name }}<br><small>{{ num($c->client?->mobile) }}</small></td><td>{{ $c->partiesLabel() }}</td><td>{{ $c->statusLabel() }}</td><td>{{ $c->next_hearing_date ? bdate($c->next_hearing_date) : '' }}</td></tr>
    @endforeach
    </tbody>
</table>
@if (! $isPdf)<p class="no-print" style="text-align:center;margin-top:16px"><button onclick="window.print()">{{ __('Print') }}</button></p><script>window.onload=()=>setTimeout(()=>window.print(),300)</script></body></html>@endif
