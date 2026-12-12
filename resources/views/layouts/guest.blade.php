<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-screen flex flex-col" x-data="appShell()" x-init="init()">
    <header class="max-w-6xl w-full mx-auto flex items-center gap-3 px-4 h-16">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-heading font-bold text-lg">
            @if ($site['logo'])<img src="{{ public_upload_url($site['logo']) }}" class="h-9 w-auto" alt="">@else<span class="grid place-items-center size-9 rounded-xl bg-primary text-white"><x-icon name="scale"/></span>@endif
            {{ $site['name'] }}
        </a>
        <div class="flex-1"></div>
        <button type="button" class="btn-ghost !p-2" @click="toggleDark()" aria-label="{{ __('Dark mode') }}"><x-icon name="moon" class="size-5 dark:hidden"/><x-icon name="sun" class="size-5 hidden dark:block"/></button>
        <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="btn-ghost btn-sm">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</a>
        @yield('nav')
    </header>
    <main class="flex-1 w-full page-enter">
        @yield('content')
    </main>
    @include('partials.footer')
</body>
</html>
