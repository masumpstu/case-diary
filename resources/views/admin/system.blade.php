@extends('layouts.admin', ['title' => __('System')])
@section('content')
<x-page-header :title="__('System')"/>
<div class="grid gap-4 lg:grid-cols-2">
    <div class="card card-pad space-y-3">
        <h2 class="card-title">{{ __('Scheduled jobs (cron)') }}</h2>
        <p class="text-sm">{{ __('Reminders, morning summaries and queued messages run from one cron job. Add one of these in cPanel → Cron Jobs.') }}</p>
        <div><div class="label">{{ __('Option 1: command (every minute)') }}</div><code class="block break-all rounded-xl bg-surface-2 p-2 text-xs">{{ $cronLine }}</code></div>
        <div><div class="label">{{ __('Option 2: web address (every 5 minutes)') }}</div><code class="block break-all rounded-xl bg-surface-2 p-2 text-xs">{{ $cronUrlLine }}</code></div>
        <p class="text-sm">{{ __('Last run') }}: <b>{{ $lastRun ? \Illuminate\Support\Carbon::parse($lastRun)->diffForHumans() : __('Never') }}</b></p>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.system.run-cron') }}">@csrf<button class="btn-outline btn-sm"><x-icon name="rotate" class="size-4"/> {{ __('Run now') }}</button></form>
            <form method="POST" action="{{ route('admin.system.cron-token') }}" onsubmit="return confirm(@js(__('The old cron address will stop working. Continue?')))">@csrf<button class="btn-ghost btn-sm">{{ __('Make new cron address') }}</button></form>
        </div>
    </div>
    <div class="card card-pad space-y-2 text-sm">
        <h2 class="card-title">{{ __('Health') }}</h2>
        @foreach ([
            [__('Messages waiting in queue'), num($pendingJobs), $pendingJobs < 50],
            [__('Failed jobs'), num($failedJobs), $failedJobs === 0],
            [__('Phone push notifications'), $vapid ? __('Ready') : __('Not available'), $vapid],
            [__('Server text reading (Tesseract)'), $tesseract ? __('Installed') : __('Not installed. Text is read on the phone instead.'), $tesseract],
            ['PHP', $php, version_compare($php, '8.3', '>=')],
            ['Laravel', $laravel, true],
        ] as [$label, $value, $ok])
            <div class="flex items-center justify-between gap-2"><span>{{ $label }}</span><span class="badge {{ $ok ? 'badge-green' : 'badge-amber' }}">{{ $value }}</span></div>
        @endforeach
        <div class="flex flex-wrap gap-2 pt-2">
            <form method="POST" action="{{ route('admin.system.clear-cache') }}">@csrf<button class="btn-outline btn-sm">{{ __('Clear cache') }}</button></form>
            <a href="{{ route('admin.system.backup') }}" class="btn-outline btn-sm"><x-icon name="download" class="size-4"/> {{ __('Download full backup') }}</a>
        </div>
    </div>
</div>
@endsection
