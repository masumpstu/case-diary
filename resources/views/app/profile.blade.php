@extends('layouts.app', ['title' => __('My profile')])
@section('content')
<x-page-header :title="__('My profile')"/>
<div class="grid gap-4 lg:grid-cols-2">
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card card-pad space-y-3">
        @csrf @method('PUT')
        <div class="flex items-center gap-3">
            @if ($user->avatar)<img src="{{ public_upload_url($user->avatar) }}" alt="" class="size-16 rounded-full object-cover">
            @else<div class="grid size-16 place-items-center rounded-full bg-primary-soft font-heading text-2xl text-primary">{{ mb_substr($user->name, 0, 1) }}</div>@endif
            <div><div class="font-semibold">{{ $user->name }}</div><div class="text-sm text-muted">{{ $user->roleLabel() }}</div></div>
        </div>
        <x-field name="name" :label="__('Name')" :value="$user->name" required/>
        <x-field name="email" type="email" :label="__('Email')" :value="$user->email" required/>
        <x-field name="phone" type="tel" :label="__('Mobile')" :value="$user->phone"/>
        <x-field name="designation" :label="__('Designation')" :value="$user->designation"/>
        <x-field name="avatar" type="file" :label="__('Photo')" accept="image/*"/>
        <button class="btn-primary">{{ __('Save') }}</button>
    </form>

    <div class="space-y-4">
        <form method="POST" action="{{ route('profile.password') }}" class="card card-pad space-y-3">
            @csrf @method('PUT')
            <h2 class="card-title">{{ __('Change password') }}</h2>
            <x-field name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password"/>
            <x-field name="password" type="password" :label="__('New password')" required autocomplete="new-password"/>
            <x-field name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password"/>
            <button class="btn-primary">{{ __('Update password') }}</button>
        </form>

        @include('partials.two-factor', ['prefix' => ''])
    </div>
</div>
@endsection
