@extends('layouts.app', ['title' => $client->exists ? __('Edit client') : __('New client')])
@section('content')
<x-page-header :title="$client->exists ? __('Edit client') : __('New client')" :back="$client->exists ? route('clients.show', $client) : route('clients.index')"/>
<form method="POST" enctype="multipart/form-data" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}" class="card card-pad grid gap-4 md:grid-cols-2 max-w-3xl">
    @csrf @if ($client->exists) @method('PUT') @endif
    <x-field name="name" :label="__('Name')" :value="$client->name" required/>
    <x-field name="father_name" :label="__('Father / husband name')" :value="$client->father_name"/>
    <x-field name="mobile" :label="__('Mobile')" :value="$client->mobile" required inputmode="tel" placeholder="01XXXXXXXXX"/>
    <x-field name="whatsapp" :label="__('WhatsApp number')" :value="$client->whatsapp" inputmode="tel" :hint="__('Leave empty if same as mobile')"/>
    <x-field name="nid" :label="__('NID number')" :value="$client->nid" inputmode="numeric"/>
    <x-field name="email" type="email" :label="__('Email')" :value="$client->email"/>
    <x-field name="address" type="textarea" rows="2" :label="__('Address')" :value="$client->address" class="md:col-span-2"/>
    <div class="md:col-span-2" x-data="{ preview: @js($client->photo ? public_upload_url($client->photo) : null) }">
        <label class="label">{{ __('Photo') }}</label>
        <div class="flex items-center gap-3">
            <template x-if="preview"><img :src="preview" class="size-16 rounded-full object-cover" alt=""></template>
            <input type="file" name="photo" accept="image/*" capture="user" class="input" @change="preview = URL.createObjectURL($event.target.files[0])">
        </div>
    </div>
    <x-field name="notes" type="textarea" :label="__('Notes')" :value="$client->notes" class="md:col-span-2"/>
    <div class="md:col-span-2 grid sm:grid-cols-3 gap-2 rounded-xl bg-surface-2 p-3">
        <x-field type="checkbox" name="sms_enabled" :label="__('SMS reminders')" :value="$client->sms_enabled"/>
        <x-field type="checkbox" name="whatsapp_enabled" :label="__('WhatsApp reminders')" :value="$client->whatsapp_enabled"/>
        <x-field type="checkbox" name="portal_enabled" :label="__('Client portal access')" :value="$client->portal_enabled"/>
    </div>
    <div class="md:col-span-2 flex justify-end gap-2"><a href="{{ url()->previous() }}" class="btn-outline">{{ __('Cancel') }}</a><button class="btn-primary">{{ __('Save client') }}</button></div>
</form>
@endsection
