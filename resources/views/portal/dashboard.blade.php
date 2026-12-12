@extends('layouts.portal', ['title' => __('My cases')])
@section('content')
<div class="space-y-4">
    <div>
        <h1 class="font-heading text-2xl">{{ __('Hello, :name', ['name' => $client->name]) }}</h1>
        <p class="text-sm text-muted">{{ $chamber?->name }}@if ($chamber?->phone) · <a class="link" href="tel:{{ $chamber->phone }}">{{ num($chamber->phone) }}</a>@endif</p>
    </div>

    <div class="grid grid-cols-3 gap-3">
        <div class="card card-pad text-center"><div class="stat-num">{{ num($cases->count()) }}</div><div class="text-xs text-muted">{{ __('Cases') }}</div></div>
        <div class="card card-pad text-center"><div class="stat-num">{{ money($paid) }}</div><div class="text-xs text-muted">{{ __('Paid') }}</div></div>
        <div class="card card-pad text-center"><div class="stat-num">{{ money(max(0, $agreed - $paid)) }}</div><div class="text-xs text-muted">{{ __('Due') }}</div></div>
    </div>

    <section class="card">
        <div class="card-pad pb-0"><h2 class="card-title">{{ __('Next hearings') }}</h2></div>
        <ul class="divide-y divide-line">
            @forelse ($hearings as $h)
                <li class="flex items-center gap-3 px-4 py-3">
                    <div class="w-16 shrink-0 rounded-xl bg-primary-soft p-1 text-center text-primary"><div class="font-heading text-xl leading-tight">{{ num($h->hearing_date->format('d')) }}</div><div class="text-xs">{{ \App\Support\Bangla::shortDate($h->hearing_date) }}</div></div>
                    <div><a class="font-semibold link" href="{{ route('portal.case', $h->legal_case_id) }}">{{ $h->legalCase?->case_no }}</a><div class="text-sm text-muted">{{ $h->purpose }}@if ($h->hearing_time) · {{ num(\Illuminate\Support\Carbon::parse($h->hearing_time)->format('h:i A')) }}@endif</div></div>
                </li>
            @empty
                <li class="px-4 py-3 text-sm text-muted">{{ __('No hearing date set yet.') }}</li>
            @endforelse
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="card-title">{{ __('My cases') }}</h2>
        @forelse ($cases as $case)
            <a href="{{ route('portal.case', $case) }}" class="card block p-3 hover:shadow-md">
                <div class="flex items-center justify-between gap-2"><span class="font-semibold">{{ $case->case_no }}</span><x-case-status :status="$case->status"/></div>
                <div class="text-sm text-muted">{{ $case->courtLabel() }}</div>
                @if ($case->next_hearing_date)<div class="mt-1 text-sm">{{ __('Next date') }}: <b>{{ bdate($case->next_hearing_date) }}</b></div>@endif
            </a>
        @empty
            <div class="card"><x-empty icon="briefcase" :text="__('No cases yet.')"/></div>
        @endforelse
    </section>

    @if ($documents->count())
    <section class="card">
        <div class="card-pad pb-0"><h2 class="card-title">{{ __('Documents shared with you') }}</h2></div>
        <ul class="divide-y divide-line">
            @foreach ($documents as $d)
                <li><a href="{{ route('portal.document', $d) }}" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-3 hover:bg-surface-2"><x-icon name="file" class="size-5 text-primary"/><span class="flex-1">{{ $d->title }}</span><span class="text-xs text-muted">{{ bdate($d->created_at) }}</span></a></li>
            @endforeach
        </ul>
    </section>
    @endif

    @if ($payments->count())
    <section class="card">
        <div class="card-pad pb-0"><h2 class="card-title">{{ __('Payments and receipts') }}</h2></div>
        <ul class="divide-y divide-line">
            @foreach ($payments as $p)
                <li class="flex items-center justify-between gap-2 px-4 py-3 text-sm">
                    <span>{{ bdate($p->paid_at) }} · {{ $p->receipt_no }}</span>
                    <span class="flex items-center gap-2"><b>{{ money($p->amount) }}</b><a class="btn-ghost btn-sm" href="{{ route('portal.receipt', $p) }}" target="_blank"><x-icon name="receipt" class="size-4"/></a></span>
                </li>
            @endforeach
        </ul>
    </section>
    @endif
</div>
@endsection
