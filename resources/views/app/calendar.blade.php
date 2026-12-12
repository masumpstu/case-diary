@extends('layouts.app', ['title' => __('Hearing calendar')])
@section('content')
<x-page-header :title="__('Hearing calendar')" :subtitle="__('Tap a hearing to open its case')">
    <x-slot:actions>
        @if (auth()->user()->hasPerm('hearings.manage'))<a href="{{ route('hearings.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('Add hearing') }}</a>@endif
    </x-slot:actions>
</x-page-header>
<div class="mb-3 flex flex-wrap gap-3 text-sm">
    @foreach (['upcoming' => __('Upcoming'), 'today' => __('Today'), 'pending' => __('Update pending'), 'done' => __('Done'), 'cancelled' => __('Cancelled')] as $k => $label)
        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-full" style="background: {{ $colors[$k] }}"></span>{{ $label }}</span>
    @endforeach
    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-full bg-red-200"></span>{{ __('Holiday') }}</span>
</div>
<div class="card card-pad">
    <div x-data="hearingCalendar('{{ route('calendar.events') }}')" x-init="init()">
        <div x-ref="cal" class="cd-calendar min-h-[60vh]" @if (auth()->user()->hasPerm('hearings.manage')) data-add-url="{{ route('hearings.create') }}" @endif></div>
    </div>
</div>
@endsection
