@extends('layouts.app', ['title' => __('Chamber settings')])
@section('content')
@php
    $tab = request('tab', session('tab', 'profile'));
    $gw = (array) $chamber->setting('sms_gateway', []);
    $wa = (array) $chamber->setting('whatsapp', []);
    $permLabels = [
        'clients.view' => __('See clients'), 'clients.manage' => __('Add & edit clients'),
        'cases.view' => __('See cases'), 'cases.manage' => __('Add & edit cases'), 'cases.delete' => __('Delete cases'),
        'hearings.view' => __('See hearings'), 'hearings.manage' => __('Add hearings & results'),
        'documents.view' => __('See documents'), 'documents.manage' => __('Upload & scan documents'),
        'accounts.view' => __('See accounts'), 'accounts.manage' => __('Receive fees & add expenses'),
        'tasks.manage' => __('Manage tasks'), 'notes.manage' => __('Write daily notes'),
        'reports.view' => __('See reports'), 'messages.send' => __('Send SMS & WhatsApp'),
        'drafts.manage' => __('Make drafts'), 'lawyers.manage' => __('Manage lawyers directory'),
        'settings.manage' => __('Chamber settings'), 'users.manage' => __('Manage team'), 'backup.download' => __('Download backup'),
    ];
    $roleLabels = ['junior' => __('Junior lawyer'), 'clerk' => __('Munshi / clerk'), 'accountant' => __('Accountant')];
@endphp
<x-page-header :title="__('Chamber settings')"/>
<div x-data="{ tab: @js($tab) }">
    <div class="tabs no-scrollbar mb-4 overflow-x-auto">
        @foreach (['profile' => __('Chamber'), 'reminders' => __('Reminders'), 'templates' => __('Message text'), 'gateway' => __('SMS gateway'), 'whatsapp' => 'WhatsApp', 'permissions' => __('Permissions')] as $k => $label)
            <button type="button" class="tab whitespace-nowrap" :class="tab === '{{ $k }}' && 'tab-active'" @click="tab = '{{ $k }}'; history.replaceState(null, '', '?tab={{ $k }}')">{{ $label }}</button>
        @endforeach
    </div>

    <form x-show="tab === 'profile'" method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data" class="card card-pad grid gap-3 md:grid-cols-2">
        @csrf @method('PUT')
        <x-field name="name" :label="__('Chamber name')" :value="$chamber->name" required/>
        <x-field name="name_en" :label="__('Chamber name (English)')" :value="$chamber->name_en"/>
        <x-field name="owner_name" :label="__('Lawyer name')" :value="$chamber->owner_name"/>
        <x-field name="bar_association" :label="__('Bar association')" :value="$chamber->bar_association"/>
        <x-field name="phone" :label="__('Phone')" :value="$chamber->phone"/>
        <x-field name="email" type="email" :label="__('Email')" :value="$chamber->email"/>
        <x-field name="address" type="textarea" :label="__('Address')" :value="$chamber->address" class="md:col-span-2"/>
        <div class="flex items-center gap-3 md:col-span-2">
            @if ($chamber->logo)<img src="{{ public_upload_url($chamber->logo) }}" alt="" class="size-14 rounded-xl object-cover">@endif
            <div class="flex-1"><x-field name="logo" type="file" :label="__('Logo (used on receipts and drafts)')" accept="image/*"/></div>
        </div>
        <div class="md:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>

    <form x-show="tab === 'reminders'" x-cloak method="POST" action="{{ route('settings.reminders') }}" class="card card-pad grid gap-4 md:grid-cols-2">
        @csrf @method('PUT')
        <x-field name="reminder_days_before" type="number" min="1" max="30" :label="__('First reminder: days before hearing')" :value="$chamber->setting('reminder_days_before')" required/>
        <x-field name="reminder_send_time" type="time" :label="__('Send reminders at')" :value="$chamber->setting('reminder_send_time')" required/>
        <x-field name="reminder_one_day" type="checkbox" :label="__('Also remind 1 day before')" :value="$chamber->setting('reminder_one_day')"/>
        <x-field name="result_message" type="checkbox" :label="__('Send result and next date after each hearing')" :value="$chamber->setting('result_message')"/>
        <x-field name="sms_reminders" type="checkbox" :label="__('Send by SMS')" :value="$chamber->setting('sms_reminders')"/>
        <x-field name="whatsapp_reminders" type="checkbox" :label="__('Send by WhatsApp')" :value="$chamber->setting('whatsapp_reminders')"/>
        <p class="hint md:col-span-2">{{ __('Each client can be switched off on their own page. SMS balance left') }}: <b>{{ num($chamber->sms_balance) }}</b></p>
        <div class="md:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>

    <form x-show="tab === 'templates'" x-cloak method="POST" action="{{ route('settings.templates') }}" class="card card-pad space-y-4">
        @csrf @method('PUT')
        <p class="text-sm">{{ __('You can use') }}: @foreach (\App\Services\Messaging\MessageService::PLACEHOLDERS as $ph)<code class="badge badge-gray">{{ $ph }}</code> @endforeach</p>
        @foreach (['reminder_before' => __('Reminder (days before)'), 'reminder_day' => __('Reminder (1 day before)'), 'result' => __('Hearing result')] as $key => $label)
            <div x-data="{ t: @js($templates[$key] ?? '') }">
                <label class="label">{{ $label }}</label>
                <textarea name="templates[{{ $key }}]" rows="3" class="input" x-model="t"></textarea>
                <p class="hint"><span x-text="cdNum(t.length)"></span> {{ __('characters') }} · <span x-text="cdNum(smsSegments(t))"></span> SMS</p>
            </div>
        @endforeach
        <div class="flex flex-wrap gap-2">
            <button class="btn-primary">{{ __('Save') }}</button>
            <button name="reset" value="1" class="btn-ghost" onclick="return confirm(@js(__('Go back to the original text?')))">{{ __('Reset to default') }}</button>
        </div>
    </form>

    <div x-show="tab === 'gateway'" x-cloak class="space-y-4">
        <form method="POST" action="{{ route('settings.gateway') }}" class="card card-pad space-y-4">
            @csrf @method('PUT')
            <x-field name="own_sms_gateway" type="checkbox" :label="__('Use my own SMS gateway account')" :value="$chamber->setting('own_sms_gateway')" :hint="__('When off, SMS goes through the service gateway and uses your SMS balance.')"/>
            @include('partials.sms-gateway-fields', ['gw' => $gw, 'presets' => $presets])
            <button class="btn-primary">{{ __('Save') }}</button>
        </form>
        <form method="POST" action="{{ route('settings.test-sms') }}" class="card card-pad flex flex-wrap items-end gap-2">
            @csrf
            <div class="flex-1"><x-field name="to" type="tel" :label="__('Send a test SMS to')" placeholder="01XXXXXXXXX" required/></div>
            <button class="btn-outline"><x-icon name="send" class="size-4"/> {{ __('Send test') }}</button>
        </form>
    </div>

    <form x-show="tab === 'whatsapp'" x-cloak method="POST" action="{{ route('settings.whatsapp') }}" class="card card-pad grid gap-3 md:grid-cols-2">
        @csrf @method('PUT')
        <p class="text-sm md:col-span-2">{{ __('Connect your WhatsApp Business (Cloud API) number to send reminders automatically. Without it, a "Send on WhatsApp" button opens WhatsApp on your phone with the message ready.') }}</p>
        <x-field name="phone_number_id" :label="__('Phone number ID')" :value="$wa['phone_number_id'] ?? ''"/>
        <div><label class="label">{{ __('Access token') }}</label><input type="password" name="access_token" class="input" autocomplete="new-password" placeholder="{{ ! empty($wa['access_token']) ? __('Saved. Leave blank to keep it.') : '' }}"></div>
        <x-field name="templates[reminder_before]" :label="__('Approved template for reminder (days before)')" :value="data_get($wa, 'templates.reminder_before')"/>
        <x-field name="templates[reminder_day]" :label="__('Approved template for reminder (1 day before)')" :value="data_get($wa, 'templates.reminder_day')"/>
        <x-field name="templates[result]" :label="__('Approved template for result')" :value="data_get($wa, 'templates.result')"/>
        <x-field name="language" :label="__('Template language code')" :value="$wa['language'] ?? 'bn'"/>
        <x-field name="param_order" :label="__('Template variables in order')" :value="$wa['param_order'] ?? 'client_name,case_no,court,date,purpose'" class="md:col-span-2" :hint="__('Comma separated, in the same order as the numbered variables in your approved template.')"/>
        <div class="md:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>

    <form x-show="tab === 'permissions'" x-cloak method="POST" action="{{ route('settings.permissions') }}" class="card">
        @csrf @method('PUT')
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>{{ __('Permission') }}</th>@foreach ($roleLabels as $l)<th class="text-center">{{ $l }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach (\App\Support\Permissions::PERMISSIONS as $perm)
                    <tr>
                        <td>{{ $permLabels[$perm] ?? $perm }}</td>
                        @foreach ($roleLabels as $role => $l)
                            <td class="text-center"><input type="checkbox" class="checkbox" name="perm[{{ $role }}][{{ $perm }}]" value="1" @checked(in_array($perm, $matrix[$role] ?? []))></td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-pad"><p class="hint mb-2">{{ __('The chamber owner always has every permission.') }}</p><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
</div>
@endsection
