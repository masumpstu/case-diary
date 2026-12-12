@extends('layouts.app', ['title' => $title])
@section('content')
<x-page-header :title="$title" :subtitle="$subtitle" :back="route('reports.index')">
    <x-slot:actions>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'print']) }}" target="_blank" class="btn-outline btn-sm"><x-icon name="printer" class="size-4"/> {{ __('Print') }}</a>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" class="btn-outline btn-sm">PDF</a>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}" class="btn-outline btn-sm">Excel</a>
    </x-slot:actions>
</x-page-header>
@if ($summary)
<div class="mb-4 flex flex-wrap gap-3">@foreach ($summary as $k => $v)<div class="card card-pad"><div class="text-sm text-muted">{{ $k }}</div><div class="stat-num">{{ $v }}</div></div>@endforeach</div>
@endif
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr>@foreach ($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($groups as $group => $rows)
                @if ($group !== '')<tr><td colspan="{{ count($headings) }}" class="bg-surface-2 font-semibold">{{ $group }}</td></tr>@endif
                @foreach ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach
            @empty
                <tr><td colspan="{{ count($headings) }}"><x-empty icon="chart" :text="__('Nothing to show.')"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
