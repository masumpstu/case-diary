@extends('layouts.install', ['step' => 4])
@section('content')
<h2 class="card-title mb-1">{{ __('Super admin account') }}</h2>
<p class="text-muted text-sm mb-4">{{ __('This account manages all chambers, packages and site settings.') }}</p>
<form method="POST" action="{{ route('install.admin.save') }}" class="grid gap-4">
    @csrf
    <x-field name="name" :label="__('Name')" required/>
    <x-field name="email" type="email" :label="__('Email')" required/>
    <x-field name="password" type="password" :label="__('Password')" required :hint="__('At least 8 characters')"/>
    <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required/>
    <div class="flex justify-end"><button class="btn-primary">{{ __('Finish installation') }}</button></div>
</form>
@endsection
