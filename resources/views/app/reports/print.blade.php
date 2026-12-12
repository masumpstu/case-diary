@php $isPdf = isset($pdf) && $pdf; @endphp
@if (! $isPdf)<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><title>{{ $title }}</title><style>@include('partials.theme-css') body{font-family:var(--f-body);padding:20px;color:#111} @media print{.no-print{display:none}}</style></head><body>@endif
<style>
    table.rep { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
    table.rep th, table.rep td { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; }
    table.rep th { background: #eee; }
    tr.grp td { background: #f4f1e8; font-weight: bold; }
    h2 { text-align: center; margin: 0 0 2px; }
    .sub { text-align: center; color: #555; margin-bottom: 10px; }
    .sum { margin-top: 10px; }
</style>
<h2>{{ chamber()?->name }}</h2>
<div class="sub"><b>{{ $title }}</b> · {{ $subtitle }}</div>
<table class="rep">
    <thead><tr>@foreach ($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($groups as $group => $rows)
        @if ($group !== '')<tr class="grp"><td colspan="{{ count($headings) }}">{{ $group }}</td></tr>@endif
        @foreach ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach
    @empty
        <tr><td colspan="{{ count($headings) }}" style="text-align:center">{{ __('Nothing to show.') }}</td></tr>
    @endforelse
    </tbody>
</table>
@if ($summary)<table class="sum">@foreach ($summary as $k => $v)<tr><td>{{ $k }}:</td><td><b>{{ $v }}</b></td></tr>@endforeach</table>@endif
@if (! $isPdf)<p class="no-print" style="text-align:center;margin-top:16px"><button onclick="window.print()">{{ __('Print') }}</button></p><script>window.onload=()=>setTimeout(()=>window.print(),300)</script></body></html>@endif
