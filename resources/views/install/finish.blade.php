@extends('layouts.install', ['step' => 5])
@section('content')
<div class="text-center mb-5">
    <span class="inline-grid place-items-center size-14 rounded-full bg-emerald-100 text-emerald-700 mb-2"><x-icon name="check" class="size-8"/></span>
    <h2 class="card-title">{{ __('Installation complete') }}</h2>
    <p class="text-muted text-sm">{{ __('The installer is now locked.') }}</p>
</div>
<div class="space-y-4 text-sm">
    <div>
        <p class="font-semibold mb-1">{{ __('Add this cron job in cPanel → Cron Jobs (Once Per Minute):') }}</p>
        <pre class="bg-surface-2 rounded-lg p-3 overflow-x-auto text-xs" x-data><code>{{ $cronLine }}</code></pre>
        <p class="hint">{{ __('If your host does not allow php commands in cron, use this URL every 5 minutes instead:') }}</p>
        <pre class="bg-surface-2 rounded-lg p-3 overflow-x-auto text-xs"><code>{{ $cronUrl }}</code></pre>
    </div>
    @if ($demo)
        <div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-900 p-3 dark:bg-amber-950/40 dark:text-amber-200 dark:border-amber-900">
            <p class="font-semibold">{{ __('Demo data added') }}</p>
            <p>{{ __('Demo chamber login: demo@casediary.test / password') }}</p>
            <p>{{ __('Demo OTP mode is on: until an SMS gateway is set, client portal codes are shown on screen. Turn it off in Super admin → SMS & WhatsApp.') }}</p>
        </div>
    @endif
</div>
<div class="mt-6 flex justify-center"><a href="{{ route('login') }}" class="btn-primary">{{ __('Go to login') }}</a></div>
@endsection
