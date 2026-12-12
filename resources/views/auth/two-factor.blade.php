@extends('layouts.auth')
@section('heading', __('Two-step verification'))
@section('subheading', __('Enter the 6-digit code from your authenticator app, or a recovery code.'))
@section('form')
<form method="POST" action="{{ route('two-factor.challenge') }}" class="grid gap-4">
    @csrf
    <x-field name="code" :label="__('Code')" required autofocus inputmode="numeric" autocomplete="one-time-code"/>
    <button class="btn-primary w-full">{{ __('Verify') }}</button>
</form>
@endsection
