@extends('layouts.portal', ['title' => __('Enter code')])
@section('content')
<div class="mx-auto max-w-sm">
    <div class="card card-pad space-y-4">
        @if ($choices && $choices->count() > 1)
            <h1 class="font-heading text-xl">{{ __('Which lawyer?') }}</h1>
            <p class="text-sm text-muted">{{ __('Your number is with more than one chamber. Choose one.') }}</p>
            <form method="POST" action="{{ route('portal.choose') }}" class="space-y-2">
                @csrf
                @foreach ($choices as $c)
                    <button name="client_id" value="{{ $c->id }}" class="card flex w-full items-center gap-3 p-3 text-start hover:shadow-md">
                        <x-icon name="building" class="size-5 text-primary"/>
                        <span><span class="block font-semibold">{{ $c->chamber?->name }}</span><span class="text-sm text-muted">{{ $c->name }}</span></span>
                    </button>
                @endforeach
            </form>
        @else
            <div class="text-center">
                <h1 class="font-heading text-xl">{{ __('Enter the code') }}</h1>
                <p class="text-sm text-muted">{{ __('If this number is with a chamber, a 6-digit code was sent to :mobile.', ['mobile' => num($mobile)]) }}</p>
            </div>
            @if ($demoCode)
                <div class="rounded-xl bg-amber-50 p-3 text-center text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    {{ __('Demo mode: SMS is not set up, so your code is shown here') }}: <b class="font-mono text-lg tracking-widest">{{ $demoCode }}</b>
                </div>
            @endif
            <form method="POST" action="{{ route('portal.verify.submit') }}" class="space-y-3">
                @csrf
                <x-field name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9০-৯]*" required autofocus class="text-center"/>
                <button class="btn-primary w-full">{{ __('Log in') }}</button>
            </form>
            <a href="{{ route('portal.login') }}" class="link block text-center text-sm">{{ __('Use another number or send again') }}</a>
        @endif
    </div>
</div>
@endsection
