@extends('layouts.auth')
@section('heading', __('Reset password'))
@section('subheading', __('We will email you a link to set a new password.'))
@section('form')
<form method="POST" action="{{ route('password.email') }}" class="grid gap-4">
    @csrf
    <x-field name="email" type="email" :label="__('Email')" required/>
    <button class="btn-primary w-full">{{ __('Send reset link') }}</button>
</form>
@endsection
@section('below')<p class="text-center text-sm mt-5"><a href="{{ route('login') }}" class="link">{{ __('Back to login') }}</a></p>@endsection
