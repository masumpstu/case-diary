@extends('layouts.app', ['title' => __('Daily notes')])
@section('content')
@php $canManage = auth()->user()->hasPerm('notes.manage'); @endphp
<x-page-header :title="__('Daily notes')" :subtitle="bdate($date, true)"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <form method="GET" class="flex items-center gap-2">
            <a class="btn-outline btn-sm" href="?date={{ \Illuminate\Support\Carbon::parse($date)->subDay()->toDateString() }}"><x-icon name="chevron-left" class="size-4"/></a>
            <input type="date" name="date" value="{{ $date }}" class="input max-w-48" onchange="this.form.submit()">
            <a class="btn-outline btn-sm" href="?date={{ \Illuminate\Support\Carbon::parse($date)->addDay()->toDateString() }}"><x-icon name="chevron-right" class="size-4"/></a>
            <a class="btn-ghost btn-sm" href="?date={{ today()->toDateString() }}">{{ __('Today') }}</a>
        </form>
        @forelse ($notes as $note)
            <div class="card card-pad">
                <div class="flex items-start justify-between gap-2">
                    <div class="text-sm text-muted">{{ $note->user?->name }} · {{ $note->created_at->format('h:i A') }}
                        @if ($note->legalCase) · <a class="link" href="{{ route('cases.show', $note->legalCase) }}">{{ $note->legalCase->case_no }}</a>@endif
                    </div>
                    @if ($canManage)<x-delete-button :action="route('notes.destroy', $note)"/>@endif
                </div>
                <div class="mt-1 whitespace-pre-line">{{ $note->body }}</div>
            </div>
        @empty
            <div class="card"><x-empty icon="note" :text="__('No notes for this day.')"/></div>
        @endforelse

        @if ($recent->count())
            <h2 class="card-title pt-4">{{ __('Recent notes') }}</h2>
            @foreach ($recent as $note)
                <a href="?date={{ $note->note_date->toDateString() }}" class="card block p-3 hover:shadow-md">
                    <div class="text-sm text-muted">{{ bdate($note->note_date) }} · {{ $note->user?->name }}</div>
                    <div class="line-clamp-2">{{ $note->body }}</div>
                </a>
            @endforeach
        @endif
    </div>
    @if ($canManage)
    <form method="POST" action="{{ route('notes.store') }}" class="card card-pad h-fit space-y-3">
        @csrf
        <h2 class="card-title">{{ __('Write a note') }}</h2>
        <x-field name="note_date" type="date" :label="__('Date')" :value="$date" required/>
        <x-field name="body" type="textarea" :label="__('Note')" rows="6" required/>
        <x-case-select :label="__('Case (optional)')"/>
        <button class="btn-primary w-full">{{ __('Save note') }}</button>
    </form>
    @endif
</div>
@endsection
