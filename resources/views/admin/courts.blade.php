@extends('layouts.admin', ['title' => __('Court list')])
@section('content')
<x-page-header :title="__('Court list')" :subtitle="__(':n courts built in', ['n' => num($total)])"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <form method="GET"><input type="search" name="q" value="{{ $q }}" class="input" placeholder="{{ __('Search court or district…') }}"></form>
        <div class="card">
            <ul class="divide-y divide-line">
                @forelse ($courts as $court)
                    <li class="px-4 py-2.5" x-data="{ edit: false }">
                        <div class="flex items-center gap-2">
                            <div class="min-w-0 flex-1"><div class="font-semibold">{{ $court->name_bn }}</div><div class="text-xs text-muted">{{ $court->name_en }} · {{ $court->district }} · {{ __($categories[$court->category] ?? $court->category) }}</div></div>
                            <button type="button" class="btn-ghost btn-sm" @click="edit = !edit"><x-icon name="edit" class="size-4"/></button>
                            <x-delete-button :action="route('admin.courts.destroy', $court)"/>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.courts.update', $court) }}" class="mt-2 grid gap-2 sm:grid-cols-3">
                            @csrf @method('PUT')
                            <input name="name_bn" value="{{ $court->name_bn }}" class="input sm:col-span-2" required>
                            <select name="category" class="input">@foreach ($categories as $k => $l)<option value="{{ $k }}" @selected($court->category === $k)>{{ __($l) }}</option>@endforeach</select>
                            <input name="name_en" value="{{ $court->name_en }}" class="input sm:col-span-2" placeholder="English">
                            <input name="division" value="{{ $court->division }}" class="input" placeholder="{{ __('Division') }}">
                            <input name="district" value="{{ $court->district }}" class="input" placeholder="{{ __('District (Bangla)') }}">
                            <input name="district_en" value="{{ $court->district_en }}" class="input" placeholder="{{ __('District (English)') }}">
                            <button class="btn-primary btn-sm">{{ __('Save') }}</button>
                        </form>
                    </li>
                @empty
                    <li><x-empty icon="building" :text="__('No courts found.')"/></li>
                @endforelse
            </ul>
        </div>
        {{ $courts->links() }}
    </div>
    <form method="POST" action="{{ route('admin.courts.store') }}" class="card card-pad h-fit space-y-3">
        @csrf
        <h2 class="card-title">{{ __('Add court') }}</h2>
        <x-field name="name_bn" :label="__('Court name (Bangla)')" required/>
        <x-field name="name_en" :label="__('Court name (English)')"/>
        <x-field name="category" type="select" :label="__('Type')" :options="collect($categories)->map(fn ($l) => __($l))->all()" value="district"/>
        <x-field name="division" :label="__('Division')"/>
        <x-field name="district" :label="__('District (Bangla)')"/>
        <x-field name="district_en" :label="__('District (English)')"/>
        <button class="btn-primary w-full">{{ __('Add') }}</button>
    </form>
</div>
@endsection
