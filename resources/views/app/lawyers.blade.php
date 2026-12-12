@extends('layouts.app', ['title' => __('Lawyers directory')])
@section('content')
@php $canManage = auth()->user()->hasPerm('lawyers.manage'); @endphp
<x-page-header :title="__('Lawyers directory')" :subtitle="__('Opposite lawyers, colleagues and bar members')"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <form method="GET"><input type="search" name="q" value="{{ $q }}" class="input" placeholder="{{ __('Search name, mobile, bar or court…') }}"></form>
        @forelse ($lawyers as $lawyer)
            <div class="card p-3" x-data="{ edit: false }">
                <div class="flex items-start gap-3">
                    <div class="grid size-11 shrink-0 place-items-center rounded-full bg-primary-soft font-heading text-lg text-primary">{{ mb_substr($lawyer->name, 0, 1) }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold">{{ $lawyer->name }}</div>
                        <div class="text-sm text-muted">{{ collect([$lawyer->bar_association, $lawyer->practice_court, $lawyer->enrollment_no ? __('Enrol.').' '.$lawyer->enrollment_no : null])->filter()->join(' · ') }}</div>
                        @if ($lawyer->address)<div class="text-sm text-muted">{{ $lawyer->address }}</div>@endif
                    </div>
                    <div class="flex shrink-0 gap-1">
                        @if ($lawyer->mobile)
                            <a href="tel:{{ $lawyer->mobile }}" class="btn-ghost btn-sm" aria-label="{{ __('Call') }}"><x-icon name="phone" class="size-4"/></a>
                            <a href="https://wa.me/{{ \App\Support\Bangla::msisdn($lawyer->mobile) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm text-green-600" aria-label="WhatsApp"><x-icon name="whatsapp" class="size-4"/></a>
                        @endif
                        @if ($canManage && $lawyer->chamber_id)
                            <button type="button" class="btn-ghost btn-sm" @click="edit = !edit" aria-label="{{ __('Edit') }}"><x-icon name="edit" class="size-4"/></button>
                            <x-delete-button :action="route('lawyers.destroy', $lawyer)"/>
                        @endif
                    </div>
                </div>
                @if ($lawyer->mobile)<div class="mt-1 ps-14 text-sm">{{ num($lawyer->mobile) }}@if ($lawyer->email) · {{ $lawyer->email }}@endif</div>@endif
                @if ($canManage && $lawyer->chamber_id)
                <form x-show="edit" x-cloak method="POST" action="{{ route('lawyers.update', $lawyer) }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                    @csrf @method('PUT')
                    @foreach (['name' => __('Name'), 'mobile' => __('Mobile'), 'bar_association' => __('Bar association'), 'practice_court' => __('Practice court'), 'enrollment_no' => __('Enrolment no'), 'email' => __('Email')] as $f => $l)
                        <input name="{{ $f }}" value="{{ $lawyer->$f }}" placeholder="{{ $l }}" class="input" @required($f === 'name')>
                    @endforeach
                    <input name="address" value="{{ $lawyer->address }}" placeholder="{{ __('Address') }}" class="input sm:col-span-2">
                    <button class="btn-primary btn-sm">{{ __('Save') }}</button>
                </form>
                @endif
            </div>
        @empty
            <div class="card"><x-empty icon="users" :text="__('No lawyers found.')"/></div>
        @endforelse
        {{ $lawyers->links() }}
    </div>
    @if ($canManage)
    <div class="space-y-4">
        <form method="POST" action="{{ route('lawyers.store') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Add lawyer') }}</h2>
            <x-field name="name" :label="__('Name')" required/>
            <x-field name="mobile" :label="__('Mobile')" type="tel"/>
            <x-field name="bar_association" :label="__('Bar association')"/>
            <x-field name="practice_court" :label="__('Practice court')"/>
            <x-field name="enrollment_no" :label="__('Enrolment no')"/>
            <x-field name="email" type="email" :label="__('Email')"/>
            <x-field name="address" :label="__('Address')"/>
            <button class="btn-primary w-full">{{ __('Save') }}</button>
        </form>
        <form method="POST" action="{{ route('lawyers.import') }}" enctype="multipart/form-data" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Import from Excel') }}</h2>
            <p class="hint">{{ __('Columns: name, bar_association, mobile, email, enrollment_no, practice_court, address') }}</p>
            <input type="file" name="file" accept=".xlsx" required class="input">
            <button class="btn-outline w-full"><x-icon name="upload" class="size-4"/> {{ __('Import') }}</button>
        </form>
    </div>
    @endif
</div>
@endsection
