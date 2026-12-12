@extends('layouts.app', ['title' => __('Hearings')])
@section('content')
<x-page-header :title="__('Hearings')">
    <x-slot:actions>
        <a href="{{ route('calendar') }}" class="btn-outline btn-sm"><x-icon name="calendar" class="size-4"/> {{ __('Calendar') }}</a>
        @if (auth()->user()->hasPerm('reports.view'))<a href="{{ route('reports.cause-list', ['date' => request('date', $tab === 'tomorrow' ? today()->addDay()->toDateString() : today()->toDateString())]) }}" class="btn-outline btn-sm"><x-icon name="printer" class="size-4"/> {{ __('Cause list') }}</a>@endif
        @if (auth()->user()->hasPerm('hearings.manage'))<a href="{{ route('hearings.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('Add hearing') }}</a>@endif
    </x-slot:actions>
</x-page-header>
@php $labels = ['upcoming' => __('Upcoming'), 'pending' => __('Update pending'), 'today' => __('Today'), 'tomorrow' => __('Tomorrow'), 'previous' => __('Previous')]; @endphp
<div class="tabs mb-3">
    @foreach ($labels as $key => $label)
        <a href="{{ route('hearings.index', ['tab' => $key]) }}" class="tab {{ $tab === $key ? 'tab-active' : '' }}">{{ $label }} <span class="{{ $key === 'pending' && $counts[$key] ? 'badge-red' : 'badge-gray' }}">{{ num($counts[$key]) }}</span></a>
    @endforeach
</div>
<form class="flex gap-2 mb-3 flex-wrap items-end">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div><label class="label text-xs">{{ __('Date') }}</label><input type="date" name="date" value="{{ request('date') }}" class="input !py-1.5"></div>
    <button class="btn-outline btn-sm">{{ __('Filter') }}</button>
    @if (request('date'))<a href="{{ route('hearings.index', ['tab' => $tab]) }}" class="btn-ghost btn-sm">{{ __('Clear') }}</a>@endif
</form>
<div class="card card-pad">
    @forelse ($hearings as $hearing)
        @include('partials.hearing-row')
    @empty
        <x-empty icon="gavel" :text="__('No hearings in this list.')"/>
    @endforelse
</div>
{{ $hearings->links() }}
@endsection
