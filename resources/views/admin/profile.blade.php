@extends('layouts.admin', ['title' => __('My profile')])
@section('content')
<x-page-header :title="__('My profile')"/>
<div class="grid gap-4 lg:grid-cols-2">
<form method="POST" action="{{ route('admin.profile.update') }}" class="card card-pad h-fit space-y-3">
    @csrf @method('PUT')
    <x-field name="name" :label="__('Name')" :value="$user->name" required/>
    <x-field name="email" type="email" :label="__('Email')" :value="$user->email" required/>
    <x-field name="password" type="password" :label="__('New password (optional)')" autocomplete="new-password"/>
    <x-field name="password_confirmation" type="password" :label="__('Confirm new password')" autocomplete="new-password"/>
    <button class="btn-primary">{{ __('Save') }}</button>
</form>
<div>@include('partials.two-factor', ['prefix' => 'admin.'])</div>
</div>
@endsection
