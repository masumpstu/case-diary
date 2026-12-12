@extends('layouts.app', ['title' => __('Cases')])
@section('content')
<x-page-header :title="__('Cases')" :subtitle="$client ? __('Client').': '.$client->name : null">
    <x-slot:actions>
        <div x-data="{ open: false }" class="relative" @click.outside="open=false">
            <button type="button" @click="open=!open" class="btn-outline btn-sm"><x-icon name="printer" class="size-4"/> {{ __('Print / export') }}</button>
            <div x-show="open" x-cloak class="absolute right-0 mt-1 card p-1 w-44 z-20 text-sm">
                <a href="{{ route('cases.print', request()->query()) }}" target="_blank" class="block px-3 py-2 rounded-lg hover:bg-surface-2">{{ __('Print') }}</a>
                <a href="{{ route('cases.print', request()->query() + ['format' => 'pdf']) }}" class="block px-3 py-2 rounded-lg hover:bg-surface-2">PDF</a>
                <a href="{{ route('cases.print', request()->query() + ['format' => 'xlsx']) }}" class="block px-3 py-2 rounded-lg hover:bg-surface-2">Excel</a>
            </div>
        </div>
        @if (auth()->user()->hasPerm('cases.manage'))<a href="{{ route('cases.create', $client ? ['client_id' => $client->id] : []) }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('New case') }}</a>@endif
    </x-slot:actions>
</x-page-header>
<div class="flex gap-2 overflow-x-auto no-scrollbar mb-3">
    <a href="{{ route('cases.index', request()->except('status', 'page')) }}" class="chip {{ ! request('status') ? 'chip-active' : '' }}">{{ __('All') }} ({{ num($counts->sum()) }})</a>
    @foreach (\App\Models\LegalCase::STATUSES as $key => $label)
        <a href="{{ route('cases.index', ['status' => $key] + request()->except('status', 'page')) }}" class="chip {{ request('status') === $key ? 'chip-active' : '' }}">{{ __($label) }} ({{ num($counts[$key] ?? 0) }})</a>
    @endforeach
</div>
<form class="card card-pad mb-4 grid gap-3 md:grid-cols-4 items-end" x-data="{ more: {{ request()->hasAny(['court_id', 'hearing_date']) ? 'true' : 'false' }} }">
    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    @if ($client)<input type="hidden" name="client_id" value="{{ $client->id }}">@endif
    <div class="md:col-span-2 relative"><x-icon name="search" class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted"/><input name="q" value="{{ request('q') }}" class="input pl-9" placeholder="{{ __('Case no, party, client or mobile') }}"></div>
    <div x-show="more" x-cloak><label class="label text-xs">{{ __('Hearing date') }}</label><input type="date" name="hearing_date" value="{{ request('hearing_date') }}" class="input"></div>
    <div class="flex gap-2"><button class="btn-primary flex-1">{{ __('Search') }}</button><button type="button" class="btn-outline" @click="more=!more" title="{{ __('More filters') }}"><x-icon name="filter" class="size-4"/></button></div>
    <div x-show="more" x-cloak class="md:col-span-4"><x-court-picker name="court_id" :value="request('court_id')" :label="__('Court')"/></div>
</form>

<div class="card overflow-hidden">
    <div class="divide-y divide-line">
        @forelse ($cases as $case)
            <a href="{{ route('cases.show', $case) }}" class="flex items-start gap-3 p-4 hover:bg-surface-2 transition">
                <span class="grid place-items-center size-10 rounded-xl bg-primary/10 text-primary shrink-0"><x-icon name="briefcase"/></span>
                <span class="flex-1 min-w-0">
                    <span class="flex items-center gap-2 flex-wrap"><span class="font-semibold">{{ $case->case_no }}</span> <x-case-status :status="$case->status"/> @if ($case->case_type)<span class="text-xs text-muted">{{ $case->case_type }}</span>@endif</span>
                    <span class="block text-sm text-muted truncate">{{ $case->courtLabel() }}</span>
                    <span class="block text-sm truncate">{{ $case->client?->name }} @if ($case->partiesLabel())<span class="text-muted">· {{ $case->partiesLabel() }}</span>@endif</span>
                </span>
                <span class="text-right shrink-0">
                    @if ($case->next_hearing_date)<span class="badge {{ $case->next_hearing_date->isToday() ? 'badge-amber' : ($case->next_hearing_date->isPast() ? 'badge-red' : 'badge-blue') }}">{{ bdate($case->next_hearing_date) }}</span><span class="block text-[11px] text-muted mt-0.5">{{ __('Next date') }}</span>@endif
                </span>
            </a>
        @empty
            <x-empty icon="briefcase" :text="__('No cases found.')"/>
        @endforelse
    </div>
</div>
{{ $cases->links() }}
@endsection
