@extends('layouts.app', ['title' => __('SMS & WhatsApp')])
@section('content')
<x-page-header :title="__('SMS & WhatsApp')"/>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('SMS balance') }}</p><p class="stat-num">{{ $gateway->usesSystemGateway ? num($chamber->sms_balance) : __('Own gateway') }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Sent') }}</p><p class="stat-num">{{ num(($stats['sent'] ?? 0) + ($stats['delivered'] ?? 0)) }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Scheduled') }}</p><p class="stat-num">{{ num($stats['scheduled'] ?? 0) }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">{{ __('Failed') }}</p><p class="stat-num text-red-700 dark:text-red-400">{{ num($stats['failed'] ?? 0) }}</p></div>
</div>
@if (! $gateway->isConfigured())
    <div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200 dark:border-amber-900 px-4 py-3 text-sm mb-4">{{ __('SMS gateway is not set up yet, so messages cannot be sent. Ask the site admin, or add your own gateway in Settings.') }}</div>
@endif
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2">
        <form class="flex gap-2 flex-wrap mb-3">
            <select name="status" class="input !w-auto !py-1.5" onchange="this.form.submit()"><option value="">{{ __('All statuses') }}</option>@foreach (['scheduled', 'sent', 'delivered', 'failed', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __(ucfirst($s)) }}</option>@endforeach</select>
            <select name="channel" class="input !w-auto !py-1.5" onchange="this.form.submit()"><option value="">{{ __('SMS & WhatsApp') }}</option><option value="sms" @selected(request('channel') === 'sms')>SMS</option><option value="whatsapp" @selected(request('channel') === 'whatsapp')>WhatsApp</option></select>
        </form>
        <div class="card card-pad">
            @forelse ($logs as $m)
                @include('app.messages.row', ['m' => $m])
                @if ($m->legalCase)<a href="{{ route('cases.show', $m->legal_case_id) }}" class="text-xs link -mt-1 block mb-1">{{ $m->legalCase->case_no }} · {{ $m->client?->name }}</a>@endif
            @empty
                <x-empty icon="message" :text="__('No messages yet.')"/>
            @endforelse
        </div>
        {{ $logs->links() }}
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('messages.send') }}" class="card card-pad grid gap-3" x-data="{ msg: '' }">@csrf
            <h2 class="card-title">{{ __('Send a message') }}</h2>
            <x-client-picker name="client_id" :label="__('Client')"/>
            <x-field name="to" :label="__('Or any mobile number')" inputmode="tel"/>
            <x-field name="channel" type="select" :label="__('Send by')" :options="['sms' => 'SMS', 'whatsapp' => 'WhatsApp']" value="sms"/>
            <div><label class="label">{{ __('Message') }}</label><textarea name="message" x-model="msg" rows="4" class="input" required maxlength="1000"></textarea><p class="hint"><span x-text="window.cdNum(msg.length)"></span> {{ __('characters') }} · <span x-text="window.cdNum(window.smsSegments(msg))"></span> SMS</p></div>
            <button class="btn-primary"><x-icon name="send" class="size-4"/> {{ __('Send') }}</button>
        </form>
        <form method="POST" action="{{ route('messages.bulk') }}" class="card card-pad grid gap-3" x-data="{ audience: 'hearing_date' }">@csrf
            <h2 class="card-title">{{ __('Bulk message') }}</h2>
            <div><label class="label">{{ __('Send to') }}</label>
                <select name="audience" x-model="audience" class="input">
                    <option value="hearing_date">{{ __('Clients with a hearing on a date') }}</option>
                    <option value="running">{{ __('All clients with running cases') }}</option>
                </select></div>
            <div x-show="audience==='hearing_date'"><x-field name="hearing_date" type="date" :label="__('Hearing date')" :value="today()->addDay()"/></div>
            <x-field name="channel" type="select" :label="__('Send by')" :options="['sms' => 'SMS', 'whatsapp' => 'WhatsApp']" value="sms"/>
            <x-field name="message" type="textarea" :label="__('Message')" :hint="__('Leave empty to use the hearing reminder template. You can use {client_name}, {case_no}, {court}, {date}, {purpose}.')"/>
            <button class="btn-secondary" onclick="return confirm(@js(__('Send to all matching clients?')))">{{ __('Send bulk') }}</button>
        </form>
    </div>
</div>
@endsection
