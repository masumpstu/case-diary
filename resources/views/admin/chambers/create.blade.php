@extends('layouts.admin', ['title' => __('Add chamber')])
@section('content')
<x-page-header :title="__('Add chamber')" :back="route('admin.chambers.index')"/>
<form method="POST" action="{{ route('admin.chambers.store') }}" class="card card-pad grid max-w-3xl gap-3 md:grid-cols-2">
    @csrf
    <x-field name="name" :label="__('Chamber name')" required/>
    <x-field name="owner_name" :label="__('Lawyer name')" required/>
    <x-field name="phone" type="tel" :label="__('Mobile')" required/>
    <x-field name="email" type="email" :label="__('Login email')" required/>
    <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password"/>
    <x-field name="plan_id" type="select" :label="__('Package')" :options="$plans->mapWithKeys(fn ($p) => [$p->id => $p->displayName()])->all()" required/>
    <div class="md:col-span-2"><button class="btn-primary">{{ __('Create chamber') }}</button></div>
</form>
@endsection
