@extends('layouts.app', ['title' => __('Dashboard')])
@section('content')
@php
    $cards = [
        ['clients', __('Clients'), 'users', route('clients.index'), 'primary'],
        ['running', __('Running cases'), 'briefcase', route('cases.index', ['status' => 'running']), 'blue'],
        ['pending', __('Hearings to update'), 'alert', route('hearings.index', ['tab' => 'pending']), 'red'],
        ['notes', __("Today's notes"), 'note', route('notes.index'), 'amber'],
        ['today', __("Today's hearings"), 'gavel', route('hearings.index', ['tab' => 'today']), 'secondary'],
        ['tomorrow', __("Tomorrow's hearings"), 'clock', route('hearings.index', ['tab' => 'tomorrow']), 'purple'],
        ['upcoming', __('Upcoming hearings'), 'calendar', route('hearings.index', ['tab' => 'upcoming']), 'blue'],
        ['cases', __('All cases'), 'list', route('cases.index'), 'primary'],
        ['order', __('Order cases'), 'file', route('cases.index', ['status' => 'order']), 'purple'],
        ['month', __('Hearings this month'), 'calendar', route('calendar'), 'green'],
        ['dues', __('Dues receivable'), 'money', auth()->user()->hasPerm('accounts.view') ? route('accounts.dues') : null, 'red'],
        ['lawyers', __('Lawyers directory'), 'scale', route('lawyers.index'), 'secondary'],
    ];
@endphp
<div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
    <div>
        <p class="text-sm text-muted">{{ bdate(today(), true) }}@if ($theme['bangla_calendar'] ?? false) · {{ \App\Support\Bangla::bangabda(today()) }}@endif</p>
        <h1 class="page-title">{{ __('Hello, :name', ['name' => auth()->user()->name]) }}</h1>
    </div>
    <div class="flex gap-2">
        @if (auth()->user()->hasPerm('cases.manage'))<a href="{{ route('cases.create') }}" class="btn-primary"><x-icon name="plus" class="size-4"/> {{ __('New case') }}</a>@endif
        @if (auth()->user()->hasPerm('clients.manage'))<a href="{{ route('clients.create') }}" class="btn-outline hidden sm:inline-flex"><x-icon name="plus" class="size-4"/> {{ __('New client') }}</a>@endif
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3" x-data="dashStats('{{ route('dashboard.stats') }}')" x-init="load()">
    @foreach ($cards as [$key, $label, $icon, $href, $tone])
        <a @if ($href) href="{{ $href }}" @endif class="card card-pad flex items-center gap-3 hover:-translate-y-0.5 hover:shadow-md transition">
            <span class="grid place-items-center size-11 rounded-xl shrink-0 {{ ['primary' => 'bg-primary/10 text-primary', 'secondary' => 'bg-secondary/10 text-secondary', 'green' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400', 'red' => 'bg-red-500/10 text-red-700 dark:text-red-400', 'amber' => 'bg-amber-500/10 text-amber-700 dark:text-amber-400', 'blue' => 'bg-sky-500/10 text-sky-700 dark:text-sky-400', 'purple' => 'bg-violet-500/10 text-violet-700 dark:text-violet-400'][$tone] }}"><x-icon :name="$icon" class="size-6"/></span>
            <span class="min-w-0 flex-1">
                <span class="block stat-num leading-tight" x-show="ready" x-cloak x-text="v['{{ $key }}']"></span>
                <span class="block skeleton h-7 w-16 mb-1" x-show="!ready"></span>
                <span class="block text-sm text-muted truncate">{{ $label }}</span>
            </span>
        </a>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-4 mt-5">
    <section class="card card-pad lg:col-span-2">
        <div class="flex items-center justify-between mb-1">
            <h2 class="card-title">{{ __("Today's hearings") }}</h2>
            <a href="{{ route('hearings.index', ['tab' => 'today']) }}" class="link text-sm">{{ __('See all') }}</a>
        </div>
        @forelse ($todayHearings as $hearing)
            @include('partials.hearing-row')
        @empty
            <x-empty icon="gavel" :text="__('No hearings today.')"/>
        @endforelse
    </section>
    <div class="space-y-4">
        <section class="card card-pad">
            <div class="flex items-center justify-between mb-2">
                <h2 class="card-title">{{ __('Update pending') }}</h2>
                <a href="{{ route('hearings.index', ['tab' => 'pending']) }}" class="link text-sm">{{ __('See all') }}</a>
            </div>
            @forelse ($pending as $h)
                <a href="{{ route('hearings.result', $h) }}" class="flex items-center justify-between gap-2 py-2 border-b border-line last:border-0 hover:text-primary">
                    <span class="min-w-0"><span class="block font-semibold truncate">{{ $h->legalCase?->case_no }}</span><span class="block text-xs text-muted truncate">{{ $h->legalCase?->client?->name }}</span></span>
                    <span class="badge-red shrink-0">{{ bdate($h->hearing_date) }}</span>
                </a>
            @empty
                <p class="text-sm text-muted py-3">{{ __('All hearings are up to date.') }}</p>
            @endforelse
        </section>
        <section class="card card-pad">
            <div class="flex items-center justify-between mb-2">
                <h2 class="card-title">{{ __('Tasks') }}</h2>
                <a href="{{ route('tasks.index') }}" class="link text-sm">{{ __('See all') }}</a>
            </div>
            @forelse ($tasks as $task)
                <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="flex items-start gap-2 py-2 border-b border-line last:border-0">@csrf
                    <button class="mt-1 size-5 rounded border border-line grid place-items-center hover:border-primary" title="{{ __('Mark done') }}"></button>
                    <span class="min-w-0"><span class="block text-sm font-semibold">{{ $task->title }}</span>
                    <span class="block text-xs text-muted">@if ($task->due_date){{ bdate($task->due_date) }}@endif @if ($task->assignee) · {{ $task->assignee->name }}@endif</span></span>
                </form>
            @empty
                <p class="text-sm text-muted py-3">{{ __('No open tasks.') }}</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
