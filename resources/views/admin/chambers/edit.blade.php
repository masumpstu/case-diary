@extends('layouts.admin', ['title' => $chamber->name])
@section('content')
<x-page-header :title="__('Edit chamber')" :subtitle="$chamber->name" :back="route('admin.chambers.show', $chamber)"/>
<form method="POST" action="{{ route('admin.chambers.update', $chamber) }}" class="card card-pad grid max-w-3xl gap-3 md:grid-cols-2">
    @csrf @method('PUT')
    <x-field name="name" :label="__('Chamber name')" :value="$chamber->name" required/>
    <x-field name="owner_name" :label="__('Lawyer name')" :value="$chamber->owner_name"/>
    <x-field name="phone" :label="__('Mobile')" :value="$chamber->phone"/>
    <x-field name="email" type="email" :label="__('Email')" :value="$chamber->email"/>
    <x-field name="bar_association" :label="__('Bar association')" :value="$chamber->bar_association"/>
    <x-field name="status" type="select" :label="__('Status')" :value="$chamber->status" :options="['trial' => __('Trial'), 'active' => __('Active'), 'suspended' => __('Suspended'), 'expired' => __('Expired')]"/>
    <x-field name="subscription_ends_at" type="date" :label="__('Valid until')" :value="$chamber->subscription_ends_at"/>
    <x-field name="sms_balance" type="number" :label="__('SMS balance')" :value="$chamber->sms_balance" required/>
    <x-field name="address" type="textarea" :label="__('Address')" :value="$chamber->address" class="md:col-span-2"/>
    <div class="md:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
