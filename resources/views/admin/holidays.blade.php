@extends('layouts.admin', ['title' => __('Holidays')])
@section('content')
@php $types = ['public' => __('Public holiday'), 'court' => __('Court holiday'), 'vacation' => __('Court vacation')]; @endphp
<x-page-header :title="__('Holidays')" :subtitle="__('Shown on every chamber calendar')"/>
<div class="mb-3 flex items-center gap-2">
    <a class="btn-outline btn-sm" href="?year={{ $year - 1 }}"><x-icon name="chevron-left" class="size-4"/></a>
    <span class="font-heading text-lg">{{ num($year) }}</span>
    <a class="btn-outline btn-sm" href="?year={{ $year + 1 }}"><x-icon name="chevron-right" class="size-4"/></a>
</div>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <ul class="divide-y divide-line">
            @forelse ($holidays as $h)
                <li class="px-4 py-2.5" x-data="{ edit: false }">
                    <div class="flex items-center gap-3">
                        <div class="w-28 shrink-0 text-sm">{{ bdate($h->date) }}@if ($h->end_date && ! $h->end_date->equalTo($h->date))<br><span class="text-muted">– {{ bdate($h->end_date) }}</span>@endif</div>
                        <div class="min-w-0 flex-1"><div class="font-semibold">{{ $h->title_bn }}</div><div class="text-xs text-muted">{{ $h->title_en }} · {{ $types[$h->type] ?? $h->type }} @if ($h->is_approximate)· <span class="badge badge-amber">{{ __('Depends on moon') }}</span>@endif</div></div>
                        <button type="button" class="btn-ghost btn-sm" @click="edit = !edit"><x-icon name="edit" class="size-4"/></button>
                        <x-delete-button :action="route('admin.holidays.destroy', $h)"/>
                    </div>
                    <form x-show="edit" x-cloak method="POST" action="{{ route('admin.holidays.update', $h) }}" class="mt-2 grid gap-2 sm:grid-cols-3">
                        @csrf @method('PUT')
                        <input type="date" name="date" value="{{ $h->date->toDateString() }}" class="input" required>
                        <input type="date" name="end_date" value="{{ $h->end_date?->toDateString() }}" class="input">
                        <select name="type" class="input">@foreach ($types as $k => $l)<option value="{{ $k }}" @selected($h->type === $k)>{{ $l }}</option>@endforeach</select>
                        <input name="title_bn" value="{{ $h->title_bn }}" class="input" required>
                        <input name="title_en" value="{{ $h->title_en }}" class="input">
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_approximate" value="0"><input type="checkbox" name="is_approximate" value="1" class="checkbox" @checked($h->is_approximate)> {{ __('Depends on moon') }}</label>
                        <button class="btn-primary btn-sm">{{ __('Save') }}</button>
                    </form>
                </li>
            @empty
                <li><x-empty icon="calendar" :text="__('No holidays for this year.')"/></li>
            @endforelse
        </ul>
    </div>
    <form method="POST" action="{{ route('admin.holidays.store') }}" class="card card-pad h-fit space-y-3">
        @csrf
        <h2 class="card-title">{{ __('Add holiday') }}</h2>
        <x-field name="date" type="date" :label="__('Date')" required/>
        <x-field name="end_date" type="date" :label="__('End date (for more than one day)')"/>
        <x-field name="title_bn" :label="__('Name (Bangla)')" required/>
        <x-field name="title_en" :label="__('Name (English)')"/>
        <x-field name="type" type="select" :label="__('Type')" :options="$types"/>
        <x-field name="is_approximate" type="checkbox" :label="__('Depends on moon')"/>
        <button class="btn-primary w-full">{{ __('Add') }}</button>
    </form>
</div>
@endsection
