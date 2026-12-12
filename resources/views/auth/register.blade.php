@extends('layouts.auth')
@section('heading', __('Create your chamber'))
@section('subheading', __('Free trial, no card needed'))
@section('form')
<form method="POST" action="{{ route('register') }}" class="grid gap-4">
    @csrf
    <x-field name="chamber_name" :label="__('Chamber name')" required :placeholder="__('e.g. Advocate Rahman Law Chamber')"/>
    <x-field name="name" :label="__('Your name')" required/>
    <x-field name="phone" :label="__('Mobile')" required inputmode="tel"/>
    <x-field name="email" type="email" :label="__('Email')" required/>
    <x-field name="bar_association" :label="__('Bar association')"/>
    <x-field name="password" type="password" :label="__('Password')" required/>
    <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required/>
    <button class="btn-primary w-full">{{ __('Start free trial') }}</button>
</form>
@endsection
@section('below')<p class="text-center text-sm mt-5">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="link">{{ __('Log in') }}</a></p>@endsection
