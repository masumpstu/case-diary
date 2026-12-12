@extends('layouts.auth')
@section('heading', __('Set a new password'))
@section('form')
<form method="POST" action="{{ route('password.update') }}" class="grid gap-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field name="email" type="email" :label="__('Email')" :value="$email" required/>
    <x-field name="password" type="password" :label="__('New password')" required/>
    <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required/>
    <button class="btn-primary w-full">{{ __('Save password') }}</button>
</form>
@endsection
