<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-screen flex flex-col" x-data="appShell()" x-init="init()">
    <header class="sticky top-0 z-20 bg-primary text-white">
        <div class="max-w-4xl mx-auto flex items-center gap-2 px-4 h-14">
            <a href="{{ route('portal.dashboard') }}" class="font-heading font-bold truncate flex-1">{{ chamber()?->name ?? $site['name'] }}</a>
            <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="text-sm px-2 py-1 rounded-lg hover:bg-white/10">{{ app()->getLocale() === 'bn' ? 'EN' : 'বাং' }}</a>
            <button type="button" class="p-2 rounded-lg hover:bg-white/10" @click="toggleDark()"><x-icon name="moon" class="size-5"/></button>
            @auth('client')
                <form method="POST" action="{{ route('portal.logout') }}">@csrf<button class="p-2 rounded-lg hover:bg-white/10" title="{{ __('Log out') }}"><x-icon name="logout" class="size-5"/></button></form>
            @endauth
        </div>
    </header>
    <main class="flex-1 max-w-4xl w-full mx-auto px-3 md:px-4 py-5 page-enter">
        <div class="mb-3"><x-flash/></div>
        @yield('content')
    </main>
    <footer class="text-center text-xs text-muted py-4">{{ __('Client portal') }} · {{ $site['name'] }}</footer>
</body>
</html>
