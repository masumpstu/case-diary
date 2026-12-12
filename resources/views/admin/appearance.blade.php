@extends('layouts.admin', ['title' => __('Appearance')])
@section('content')
@php $googleFonts = collect(\App\Support\Theme::FONTS)->filter(fn ($t) => $t === 'google')->keys()->values(); @endphp
<x-page-header :title="__('Appearance')" :subtitle="__('Colours, fonts and sizes for the whole app. Changes show live on this page before you save.')"/>
<div x-data="themeEditor({ theme: @js($current), presets: @js($presets), googleFonts: @js($googleFonts) })" x-init="init()" class="grid gap-4 xl:grid-cols-3">
    <form method="POST" action="{{ route('admin.appearance.update') }}" class="space-y-4 xl:col-span-2">
        @csrf @method('PUT')
        <input type="hidden" name="preset" :value="t.preset">
        <div class="card card-pad space-y-3">
            <h2 class="card-title">{{ __('Ready-made themes') }}</h2>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach ($presets as $key => $p)
                    <button type="button" class="flex items-center gap-2 rounded-xl border p-2 text-start" :class="t.preset === '{{ $key }}' ? 'border-primary ring-2 ring-primary' : 'border-line'" @click="applyPreset('{{ $key }}')">
                        <span class="flex">@foreach (['primary', 'secondary', 'accent', 'background'] as $c)<span class="size-5 rounded-full border border-white" style="background: {{ $p[$c] }}; margin-inline-start: -4px"></span>@endforeach</span>
                        <span class="text-sm font-semibold">{{ __($p['label']) }}</span>
                    </button>
                @endforeach
            </div>
        </div>
        <div class="card card-pad space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="card-title">{{ __('Custom colours') }}</h2>
                <button type="submit" form="from-logo" class="btn-outline btn-sm"><x-icon name="image" class="size-4"/> {{ __('Make theme from logo') }}</button>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach (['primary' => __('Main colour'), 'secondary' => __('Second colour'), 'accent' => __('Accent'), 'background' => __('Background'), 'surface' => __('Cards'), 'text' => __('Text')] as $key => $label)
                    <label class="block">
                        <span class="label">{{ $label }}</span>
                        <span class="flex items-center gap-2">
                            <input type="color" class="h-10 w-12 cursor-pointer rounded-lg border border-line bg-transparent" x-model="t.{{ $key }}" @input="t.preset = 'custom'">
                            <input type="text" name="{{ $key }}" class="input font-mono text-sm" x-model="t.{{ $key }}" pattern="#[0-9a-fA-F]{6}">
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="card card-pad grid gap-3 sm:grid-cols-2">
            <h2 class="card-title sm:col-span-2">{{ __('Fonts and text size') }}</h2>
            <label><span class="label">{{ __('Heading font') }}</span><select name="heading_font" class="input" x-model="t.heading_font">@foreach ($fonts as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach</select></label>
            <label><span class="label">{{ __('Body font') }}</span><select name="body_font" class="input" x-model="t.body_font">@foreach ($fonts as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach</select></label>
            <label><span class="label">{{ __('Text size on computer') }}: <b x-text="t.font_size_desktop + 'px'"></b></span><input type="range" min="12" max="24" name="font_size_desktop" x-model="t.font_size_desktop" class="w-full accent-[var(--c-primary)]"></label>
            <label><span class="label">{{ __('Text size on phone') }}: <b x-text="t.font_size_mobile + 'px'"></b></span><input type="range" min="12" max="22" name="font_size_mobile" x-model="t.font_size_mobile" class="w-full accent-[var(--c-primary)]"></label>
            <label><span class="label">{{ __('Line spacing') }}: <b x-text="t.line_height"></b></span><input type="range" min="1.3" max="2.2" step="0.05" name="line_height" x-model="t.line_height" class="w-full accent-[var(--c-primary)]"></label>
            <label><span class="label">{{ __('Corner roundness') }}: <b x-text="t.radius + 'px'"></b></span><input type="range" min="0" max="28" name="radius" x-model="t.radius" class="w-full accent-[var(--c-primary)]"></label>
        </div>
        <div class="card card-pad grid gap-3 sm:grid-cols-2">
            <h2 class="card-title sm:col-span-2">{{ __('Numbers, dates and dark mode') }}</h2>
            <label><span class="label">{{ __('Numbers') }}</span><select name="numerals" class="input" x-model="t.numerals"><option value="bn">{{ __('Bangla (১২৩)') }}</option><option value="en">{{ __('English (123)') }}</option></select></label>
            <label><span class="label">{{ __('Dark mode') }}</span><select name="dark_mode" class="input" x-model="t.dark_mode"><option value="light">{{ __('Off') }}</option><option value="dark">{{ __('On') }}</option><option value="auto">{{ __('Follow phone setting') }}</option></select></label>
            <label class="flex items-center gap-2"><input type="hidden" name="show_font_controls" value="0"><input type="checkbox" class="checkbox" name="show_font_controls" value="1" x-model="t.show_font_controls"> {{ __('Show A- A A+ buttons to users') }}</label>
            <label class="flex items-center gap-2"><input type="hidden" name="show_dark_toggle" value="0"><input type="checkbox" class="checkbox" name="show_dark_toggle" value="1" x-model="t.show_dark_toggle"> {{ __('Let users switch dark mode') }}</label>
            <label class="flex items-center gap-2 sm:col-span-2"><input type="hidden" name="bangla_calendar" value="0"><input type="checkbox" class="checkbox" name="bangla_calendar" value="1" x-model="t.bangla_calendar"> {{ __('Show Bangla calendar year (বঙ্গাব্দ) with dates') }}</label>
        </div>
        <div class="flex flex-wrap gap-2">
            <button class="btn-primary"><x-icon name="check" class="size-4"/> {{ __('Save appearance') }}</button>
            <button type="submit" form="reset-theme" class="btn-ghost" onclick="return confirm(@js(__('Go back to the original look?')))">{{ __('Reset to default') }}</button>
        </div>
    </form>

    <div class="space-y-4">
        <div class="card card-pad space-y-3 xl:sticky xl:top-20">
            <h2 class="card-title">{{ __('Live preview') }}</h2>
            <div class="rounded-card border border-line bg-bg p-3">
                <div class="mb-2 flex items-center justify-between rounded-xl bg-primary px-3 py-2 text-white"><span class="font-heading">{{ $site['name'] }}</span><x-icon name="bell" class="size-4"/></div>
                <div class="card card-pad space-y-2">
                    <div class="font-heading text-lg">দেওয়ানী মামলা নং ১২৩/২০২৬</div>
                    <p class="text-sm text-muted">যুগ্ম জেলা জজ আদালত, ঢাকা · পরবর্তী তারিখ ১৫ ডিসেম্বর</p>
                    <div class="flex flex-wrap gap-1"><span class="badge badge-green">চলমান</span><span class="badge badge-amber">সাক্ষী</span></div>
                    <div class="flex gap-2"><button type="button" class="btn-primary btn-sm">{{ __('Save') }}</button><button type="button" class="btn-outline btn-sm">{{ __('Cancel') }}</button><span class="btn-sm btn bg-secondary text-white">{{ __('Second') }}</span></div>
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.fonts.store') }}" enctype="multipart/form-data" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Upload your own font') }}</h2>
            <x-field name="name" :label="__('Font name')" required/>
            <input type="file" name="file" accept=".ttf,.otf,.woff,.woff2" required class="input">
            <button class="btn-outline w-full"><x-icon name="upload" class="size-4"/> {{ __('Upload font') }}</button>
            @if ($customFonts->count())
                <ul class="divide-y divide-line text-sm">
                    @foreach ($customFonts as $font)
                        <li class="flex items-center justify-between py-1.5"><span style="font-family: '{{ $font->name }}'">{{ $font->name }} — আমার সোনার বাংলা</span>
                            <x-delete-button :action="route('admin.fonts.destroy', $font)"/></li>
                    @endforeach
                </ul>
            @endif
        </form>
    </div>
    <form id="from-logo" method="POST" action="{{ route('admin.appearance.from-logo') }}">@csrf</form>
    <form id="reset-theme" method="POST" action="{{ route('admin.appearance.reset') }}">@csrf</form>
</div>
@endsection
