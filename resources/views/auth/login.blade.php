@extends('layouts.auth')
@section('heading', __('Log in'))
@section('subheading', __('Welcome back to your case diary'))
@section('form')
<form method="POST" action="{{ route('login') }}" class="grid gap-4">
    @csrf
    <x-field name="email" :label="__('Email or mobile')" required autofocus autocomplete="username"/>
    <x-field name="password" type="password" :label="__('Password')" required autocomplete="current-password"/>
    <div class="flex items-center justify-between">
        <x-field type="checkbox" name="remember" :label="__('Remember me')"/>
        <a href="{{ route('password.request') }}" class="link text-sm">{{ __('Forgot password?') }}</a>
    </div>
    <button class="btn-primary w-full">{{ __('Log in') }}</button>
</form>
@endsection
@section('below')
<div class="text-center text-sm mt-5 space-y-2">
    @if (setting('site.registration_open', true))<p>{{ __("Don't have an account?") }} <a href="{{ route('register') }}" class="link">{{ __('Start a free trial') }}</a></p>@endif
    <p><a href="{{ route('portal.login') }}" class="link">{{ __('Client? Log in to the client portal') }}</a></p>
</div>
@endsection
