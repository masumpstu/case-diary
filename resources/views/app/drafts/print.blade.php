@php $isPdf = isset($pdf) && $pdf; @endphp
@if (! $isPdf)<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $draft->title }}</title><style>@include('partials.theme-css') body{font-family:var(--f-body);color:#111;background:#f5f5f4;margin:0;padding:16px} .page{max-width:800px;margin:0 auto;background:#fff;padding:48px 56px;min-height:1000px} @page{size:A4;margin:18mm} @media print{body{background:#fff;padding:0}.page{padding:0;min-height:0}.no-print{display:none}}</style></head><body><div class="page">@endif
<style>
    .draft { font-size: 13pt; line-height: 1.8; }
    .draft h1, .draft h2, .draft h3 { text-align: center; margin: 6px 0 10px; }
    .draft p { margin: 0 0 8px; }
    .draft table { width: 100%; border-collapse: collapse; }
    .draft td, .draft th { padding: 4px; vertical-align: top; }
</style>
<div class="draft">{!! $draft->body !!}</div>
@if (! $isPdf)
</div>
<p class="no-print" style="text-align:center;margin-top:16px"><button onclick="window.print()" style="padding:8px 18px">{{ __('Print') }}</button></p>
<script>window.onload = () => setTimeout(() => window.print(), 300)</script>
</body></html>
@endif
