@extends('layouts.admin', ['title' => $plan->exists ? __('Edit package') : __('New package')])
@section('content')
<x-page-header :title="$plan->exists ? __('Edit package') : __('New package')" :back="route('admin.plans.index')"/>
<form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="card card-pad grid max-w-3xl gap-3 md:grid-cols-2">
    @csrf
    @if ($plan->exists) @method('PUT') @endif
    <x-field name="name" :label="__('Name (Bangla)')" :value="$plan->name" required/>
    <x-field name="name_en" :label="__('Name (English)')" :value="$plan->name_en"/>
    <x-field name="type" type="select" :label="__('Type')" :value="$plan->type" :options="['trial' => __('Trial'), 'monthly' => __('Monthly'), 'yearly' => __('Yearly')]"/>
    <x-field name="price" type="number" step="0.01" :label="__('Price (BDT)')" :value="$plan->price ?? 0" required/>
    <x-field name="duration_days" type="number" :label="__('Days')" :value="$plan->duration_days" required/>
    <x-field name="sms_credits" type="number" :label="__('SMS included')" :value="$plan->sms_credits ?? 0" required/>
    <x-field name="max_cases" type="number" :label="__('Max cases')" :value="$plan->max_cases" :hint="__('Blank means unlimited')"/>
    <x-field name="max_storage_mb" type="number" :label="__('Max storage (MB)')" :value="$plan->max_storage_mb" :hint="__('Blank means unlimited')"/>
    <x-field name="max_users" type="number" :label="__('Max team members')" :value="$plan->max_users" :hint="__('Blank means unlimited')"/>
    <x-field name="sort" type="number" :label="__('Order')" :value="$plan->sort ?? 0"/>
    <x-field name="description" type="textarea" :label="__('Description')" :value="$plan->description" class="md:col-span-2"/>
    <x-field name="is_active" type="checkbox" :label="__('Show to customers')" :value="$plan->is_active"/>
    <x-field name="is_default_trial" type="checkbox" :label="__('Give this to new sign-ups')" :value="$plan->is_default_trial"/>
    <div class="md:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
