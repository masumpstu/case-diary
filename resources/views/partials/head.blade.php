<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="{{ $theme['primary'] }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $site['name'] }}">
<title>{{ isset($title) && $title ? $title.' — ' : '' }}{{ $site['name'] }}</title>
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="icon" href="{{ public_upload_url($site['favicon'], asset('favicon.ico')) }}">
<link rel="apple-touch-icon" href="{{ public_upload_url(setting('site.icon_192'), asset('icons/icon-192.png')) }}">
@if ($gf = \App\Support\Theme::googleFontsUrl($theme))
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ $gf }}">
@endif
<style>@include('partials.theme-css')</style>
<script>
    (function () {
        var mode = localStorage.getItem('cd-dark') || @js($theme['dark_mode'] ?? 'light');
        if (mode === 'dark' || (mode === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
        @if ($theme['show_font_controls'] ?? true)
        var s = parseFloat(localStorage.getItem('cd-font-scale') || '1'); if (s) document.documentElement.style.setProperty('--fs-scale', s);
        @endif
    })();
    window.CD = { locale: @js(app()->getLocale()), numerals: @js(\App\Support\Bangla::numerals()), csrf: @js(csrf_token()), vapid: @js(\App\Services\WebPushService::keys()["publicKey"] ?? null), sw: @js(asset('sw.js')), push: @js(auth('web')->check() && Route::has('push.subscribe') ? route('push.subscribe') : null) };
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
