@extends('layouts.portal', ['title' => __('Client login')])
@section('content')
<div class="mx-auto max-w-sm">
    <div class="card card-pad space-y-4">
        <div class="text-center">
            <div class="mx-auto grid size-14 place-items-center rounded-full bg-primary-soft text-primary"><x-icon name="lock" class="size-7"/></div>
            <h1 class="mt-2 font-heading text-xl">{{ __('See your case') }}</h1>
            <p class="text-sm text-muted">{{ __('Enter the mobile number you gave your lawyer. We will send you a login code.') }}</p>
        </div>
        <form method="POST" action="{{ route('portal.otp') }}" class="space-y-3">
            @csrf
            <x-field name="mobile" type="tel" :label="__('Mobile number')" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" required autofocus/>
            <button class="btn-primary w-full">{{ __('Send code') }}</button>
        </form>
    </div>
</div>
@endsection
