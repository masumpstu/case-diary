@extends('layouts.portal', ['title' => $case->case_no])
@section('content')
@php $paid = $case->payments->sum('amount'); @endphp
<div class="space-y-4">
    <a href="{{ route('portal.dashboard') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4"/> {{ __('My cases') }}</a>
    <div class="card card-pad space-y-1">
        <div class="flex items-center justify-between gap-2"><h1 class="font-heading text-xl">{{ $case->case_no }}</h1><x-case-status :status="$case->status"/></div>
        <p class="text-sm text-muted">{{ collect([$case->case_type, $case->courtLabel()])->filter()->join(' · ') }}</p>
        @if ($case->partiesLabel())<p class="text-sm">{{ $case->partiesLabel() }}</p>@endif
        @if ($case->next_hearing_date)<p class="pt-1">{{ __('Next date') }}: <b>{{ bdate($case->next_hearing_date, true) }}</b></p>@endif
        @if ($case->agreed_fee > 0)<p class="text-sm">{{ __('Fee') }}: {{ money($case->agreed_fee) }} · {{ __('Paid') }}: {{ money($paid) }} · {{ __('Due') }}: <b>{{ money(max(0, $case->agreed_fee - $paid)) }}</b></p>@endif
    </div>
    <section class="card">
        <div class="card-pad pb-0"><h2 class="card-title">{{ __('Hearing history') }}</h2></div>
        <ul class="divide-y divide-line">
            @forelse ($case->hearings as $h)
                <li class="px-4 py-3">
                    <div class="flex items-center justify-between gap-2"><b>{{ bdate($h->hearing_date) }}</b><span class="badge {{ $h->status === 'done' ? 'badge-green' : ($h->status === 'cancelled' ? 'badge-gray' : 'badge-blue') }}">{{ $h->purpose }}</span></div>
                    @if ($h->result)<div class="text-sm">{{ __('Result') }}: {{ $h->result }}</div>@endif
                </li>
            @empty
                <li class="px-4 py-3 text-sm text-muted">{{ __('No hearings yet.') }}</li>
            @endforelse
        </ul>
    </section>
    @if ($documents->count())
    <section class="card">
        <div class="card-pad pb-0"><h2 class="card-title">{{ __('Documents') }}</h2></div>
        <ul class="divide-y divide-line">
            @foreach ($documents as $d)
                <li><a href="{{ route('portal.document', $d) }}" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-3 hover:bg-surface-2"><x-icon name="file" class="size-5 text-primary"/><span class="flex-1">{{ $d->title }}</span></a></li>
            @endforeach
        </ul>
    </section>
    @endif
    <p class="text-center text-sm text-muted">{{ __('Questions? Call your lawyer') }}@if ($chamber?->phone): <a class="link" href="tel:{{ $chamber->phone }}">{{ num($chamber->phone) }}</a>@endif</p>
</div>
@endsection
