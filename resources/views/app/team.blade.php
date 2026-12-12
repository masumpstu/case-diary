@extends('layouts.app', ['title' => __('Team')])
@section('content')
@php $roles = ['junior' => __('Junior lawyer'), 'clerk' => __('Munshi / clerk'), 'accountant' => __('Accountant')]; @endphp
<x-page-header :title="__('Team')" :subtitle="__('Give your juniors, munshi and accountant their own login')">
    <x-slot:actions><a href="{{ route('settings.edit', ['tab' => 'permissions']) }}" class="btn-outline btn-sm"><x-icon name="shield" class="size-4"/> {{ __('Permissions') }}</a></x-slot:actions>
</x-page-header>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        @foreach ($users as $member)
            <div class="card p-3" x-data="{ edit: false }">
                <div class="flex items-center gap-3">
                    <div class="grid size-11 shrink-0 place-items-center rounded-full bg-primary-soft font-heading text-lg text-primary">{{ mb_substr($member->name, 0, 1) }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold">{{ $member->name }} @unless ($member->is_active)<span class="badge badge-red">{{ __('Inactive') }}</span>@endunless</div>
                        <div class="text-sm text-muted">{{ $member->roleLabel() }} · {{ $member->email }} @if ($member->phone) · {{ num($member->phone) }}@endif</div>
                    </div>
                    @if ($member->role !== 'owner' && $member->id !== auth()->id())
                        <button type="button" class="btn-ghost btn-sm" @click="edit = !edit" aria-label="{{ __('Edit') }}"><x-icon name="edit" class="size-4"/></button>
                        <x-delete-button :action="route('team.destroy', $member)" :confirm="__('Remove this person from your chamber?')"/>
                    @endif
                </div>
                @if ($member->role !== 'owner')
                <form x-show="edit" x-cloak method="POST" action="{{ route('team.update', $member) }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $member->name }}" class="input" required>
                    <input name="phone" value="{{ $member->phone }}" class="input" placeholder="{{ __('Mobile') }}">
                    <input name="designation" value="{{ $member->designation }}" class="input" placeholder="{{ __('Designation') }}">
                    <select name="role" class="input">@foreach ($roles as $k => $l)<option value="{{ $k }}" @selected($member->role === $k)>{{ $l }}</option>@endforeach</select>
                    <input type="password" name="password" class="input" placeholder="{{ __('New password (optional)') }}" autocomplete="new-password">
                    <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="checkbox" @checked($member->is_active)> {{ __('Can log in') }}</label>
                    <button class="btn-primary btn-sm">{{ __('Save') }}</button>
                </form>
                @endif
            </div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('team.store') }}" class="card card-pad h-fit space-y-3">
        @csrf
        <h2 class="card-title">{{ __('Add team member') }}</h2>
        <x-field name="name" :label="__('Name')" required/>
        <x-field name="email" type="email" :label="__('Email (used to log in)')" required/>
        <x-field name="phone" type="tel" :label="__('Mobile')"/>
        <x-field name="role" type="select" :label="__('Role')" :options="$roles" required/>
        <x-field name="designation" :label="__('Designation')"/>
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password"/>
        <button class="btn-primary w-full">{{ __('Add') }}</button>
    </form>
</div>
@endsection
