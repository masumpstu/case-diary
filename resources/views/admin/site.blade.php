@extends('layouts.admin', ['title' => __('Site & branding')])
@section('content')
<x-page-header :title="__('Site & branding')" :subtitle="__('Name, logo, contact details and footer')"/>
<form method="POST" action="{{ route('admin.site.update') }}" enctype="multipart/form-data" class="grid gap-4 lg:grid-cols-2">
    @csrf @method('PUT')
    <div class="card card-pad space-y-3">
        <h2 class="card-title">{{ __('Basics') }}</h2>
        <x-field name="name" :label="__('Site name')" :value="$s['name'] ?? ''" required/>
        <x-field name="tagline" :label="__('Tagline')" :value="$s['tagline'] ?? ''"/>
        <x-field name="default_locale" type="select" :label="__('Default language')" :value="setting('default_locale', 'bn')" :options="['bn' => 'বাংলা', 'en' => 'English']"/>
        <x-field name="registration_open" type="checkbox" :label="__('Let new chambers sign up')" :value="$s['registration_open'] ?? true"/>
        <x-field name="landing_enabled" type="checkbox" :label="__('Show the public home page')" :value="$s['landing_enabled'] ?? true"/>
        <x-field name="footer_text" :label="__('Footer text')" :value="$s['footer_text'] ?? ''"/>
        <x-field name="payment_info" type="textarea" rows="4" :label="__('How chambers pay you')" :value="$s['payment_info'] ?? ''" :hint="__('Shown on the subscription page, e.g. bKash merchant number')"/>
    </div>
    <div class="card card-pad space-y-4">
        <h2 class="card-title">{{ __('Logo and images') }}</h2>
        @foreach (['logo' => __('Logo'), 'favicon' => __('Favicon (browser tab icon)'), 'header_image' => __('Home page header image')] as $key => $label)
            <div class="flex items-center gap-3">
                <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-line bg-surface-2">
                    @if (! empty($s[$key]))<img src="{{ public_upload_url($s[$key]) }}" alt="" class="size-full object-contain">@else<x-icon name="image" class="size-6 text-muted"/>@endif
                </div>
                <div class="flex-1 space-y-1">
                    <label class="label">{{ $label }}</label>
                    <input type="file" name="{{ $key }}" accept="image/*,.ico" class="input">
                    @if (! empty($s[$key]))<label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="remove_{{ $key }}" value="1"> {{ __('Remove') }}</label>@endif
                </div>
            </div>
        @endforeach
        <p class="hint">{{ __('App icons for phones are made from the logo automatically.') }}</p>
    </div>
    <div class="card card-pad space-y-3">
        <h2 class="card-title">{{ __('Contact (footer)') }}</h2>
        <x-field name="address" type="textarea" :label="__('Address')" :value="$s['address'] ?? ''"/>
        <x-field name="phone" :label="__('Phone')" :value="$s['phone'] ?? ''"/>
        <x-field name="email" type="email" :label="__('Email')" :value="$s['email'] ?? ''"/>
        <x-field name="map_embed" type="textarea" :label="__('Google Map embed')" :value="$s['map_embed'] ?? ''" :hint="__('Paste the embed code or link from Google Maps → Share → Embed a map')"/>
    </div>
    <div class="card card-pad space-y-3">
        <h2 class="card-title">{{ __('Social links') }}</h2>
        @foreach (['facebook' => 'Facebook', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'website' => __('Website')] as $k => $l)
            <x-field name="social[{{ $k }}]" type="url" :label="$l" :value="$s['social'][$k] ?? ''" placeholder="https://"/>
        @endforeach
    </div>
    <div class="lg:col-span-2"><button class="btn-primary"><x-icon name="check" class="size-4"/> {{ __('Save') }}</button></div>
</form>
@endsection
