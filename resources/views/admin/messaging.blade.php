@extends('layouts.admin', ['title' => __('SMS & WhatsApp')])
@section('content')
<x-page-header :title="__('SMS & WhatsApp')" :subtitle="__('The service gateway used by every chamber that does not have its own')">
    <x-slot:actions><a href="{{ route('admin.messaging.logs') }}" class="btn-outline btn-sm"><x-icon name="list" class="size-4"/> {{ __('Send log') }}</a></x-slot:actions>
</x-page-header>
<div class="grid gap-4 lg:grid-cols-2">
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.messaging.sms') }}" class="card card-pad space-y-3">
            @csrf @method('PUT')
            <h2 class="card-title">{{ __('SMS gateway') }}</h2>
            <x-field name="enabled" type="checkbox" :label="__('Sending is on')" :value="$sms['enabled'] ?? false"/>
            @include('partials.sms-gateway-fields', ['gw' => $sms, 'presets' => $presets])
            <x-field name="id_path" :label="__('Message ID in reply (JSON path, optional)')" :value="$sms['id_path'] ?? ''" placeholder="data.message_id" :hint="__('Used to match delivery reports.')"/>
            <div class="rounded-xl bg-surface-2 p-3 text-sm">
                <div class="font-semibold">{{ __('Delivery report address') }}</div>
                <code class="break-all text-xs">{{ route('webhooks.sms', $sms['webhook_token']) }}?id={message_id}&status={status}</code>
            </div>
            <x-field name="portal_demo_otp" type="checkbox" :label="__('Client portal demo mode: show the login code on screen when SMS cannot be sent')" :value="$demoOtp" :hint="__('Turn this off once SMS works.')"/>
            <button class="btn-primary">{{ __('Save') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.messaging.test') }}" class="card card-pad flex flex-wrap items-end gap-2">
            @csrf
            <div class="flex-1"><x-field name="to" type="tel" :label="__('Send a test SMS to')" placeholder="01XXXXXXXXX" required/></div>
            <button class="btn-outline"><x-icon name="send" class="size-4"/> {{ __('Send test') }}</button>
        </form>
    </div>
    <form method="POST" action="{{ route('admin.messaging.whatsapp') }}" class="card card-pad h-fit space-y-3">
        @csrf @method('PUT')
        <h2 class="card-title">{{ __('WhatsApp Cloud API') }}</h2>
        <p class="text-sm text-muted">{{ __('From Meta for Developers → your app → WhatsApp → API setup. Messages to clients use approved templates.') }}</p>
        <x-field name="phone_number_id" :label="__('Phone number ID')" :value="$wa['phone_number_id'] ?? ''"/>
        <div><label class="label">{{ __('Permanent access token') }}</label><input type="password" name="access_token" class="input" autocomplete="new-password" placeholder="{{ ! empty($wa['access_token']) ? __('Saved. Leave blank to keep it.') : '' }}"></div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="templates[reminder_before]" :label="__('Template: reminder (days before)')" :value="data_get($wa, 'templates.reminder_before')"/>
            <x-field name="templates[reminder_day]" :label="__('Template: reminder (1 day before)')" :value="data_get($wa, 'templates.reminder_day')"/>
            <x-field name="templates[result]" :label="__('Template: result')" :value="data_get($wa, 'templates.result')"/>
            <x-field name="template_name" :label="__('Template: other messages')" :value="$wa['template_name'] ?? ''"/>
            <x-field name="language" :label="__('Language code')" :value="$wa['language'] ?? 'bn'"/>
            <x-field name="api_version" :label="__('Graph API version')" :value="$wa['api_version'] ?? 'v21.0'"/>
        </div>
        <x-field name="param_order" :label="__('Template variables in order')" :value="$wa['param_order'] ?? 'client_name,case_no,court,date,purpose'"/>
        <div class="rounded-xl bg-surface-2 p-3 text-sm space-y-1">
            <div class="font-semibold">{{ __('Webhook (for delivery status)') }}</div>
            <code class="block break-all text-xs">{{ url('/webhooks/whatsapp') }}</code>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="verify_token" :label="__('Webhook verify token')" :value="$wa['verify_token'] ?? ''"/>
            <div><label class="label">{{ __('App secret') }}</label><input type="password" name="app_secret" class="input" autocomplete="new-password" placeholder="{{ ! empty($wa['app_secret']) ? __('Saved. Leave blank to keep it.') : '' }}"></div>
        </div>
        <button class="btn-primary">{{ __('Save') }}</button>
    </form>
</div>
@endsection
