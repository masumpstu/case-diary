@php
    $nav = [
        ['admin.dashboard', 'home', __('Dashboard')],
        ['admin.chambers.index', 'building', __('Chambers')],
        ['admin.plans.index', 'star', __('Packages')],
        ['admin.payments.index', 'money', __('Payments')],
        ['admin.messaging.edit', 'message', __('SMS & WhatsApp')],
        ['admin.courts.index', 'gavel', __('Courts')],
        ['admin.holidays.index', 'calendar', __('Holidays')],
        ['admin.lawyers.index', 'scale', __('Lawyers directory')],
        ['admin.appearance.edit', 'palette', __('Fonts & colours')],
        ['admin.site.edit', 'globe', __('Site settings')],
        ['admin.system', 'database', __('System & cron')],
        ['admin.activity', 'history', __('Activity log')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-screen" x-data="appShell()" x-init="init()">
<div class="flex min-h-screen">
    <aside class="fixed inset-y-0 left-0 z-40 w-64 bg-surface border-r border-line flex flex-col transition-transform lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen" :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex items-center gap-3 px-5 h-16 border-b border-line">
            <span class="grid place-items-center size-9 rounded-xl bg-primary text-white"><x-icon name="shield"/></span>
            <span><span class="block font-heading font-bold leading-tight">{{ $site['name'] }}</span><span class="block text-xs text-muted">{{ __('Super admin') }}</span></span>
        </div>
        <nav class="flex-1 overflow-y-auto p-3 space-y-0.5">
            @foreach ($nav as [$route, $icon, $label])
                @php $active = request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'*') || request()->routeIs($route); @endphp
                <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2 {{ $active ? 'bg-primary text-white font-semibold' : 'hover:bg-surface-2' }}"><x-icon :name="$icon"/> {{ $label }}</a>
            @endforeach
        </nav>
        <div class="p-3 border-t border-line space-y-1 text-sm">
            <a href="{{ route('admin.profile') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2"><x-icon name="user" class="size-4"/> {{ auth()->user()->name }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2 text-red-600"><x-icon name="logout" class="size-4"/> {{ __('Log out') }}</button></form>
        </div>
    </aside>
    <div x-show="sidebar" x-cloak @click="sidebar=false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>
    <div class="flex-1 min-w-0">
        <header class="sticky top-0 z-20 bg-surface/90 backdrop-blur border-b border-line h-14 flex items-center gap-2 px-3 md:px-6">
            <button class="lg:hidden btn-ghost !p-2" @click="sidebar=true" aria-label="Menu"><x-icon name="menu"/></button>
            <span class="font-heading font-bold lg:hidden">{{ __('Super admin') }}</span>
            <div class="flex-1"></div>
            <button type="button" class="btn-ghost !p-2" @click="toggleDark()"><x-icon name="moon" class="size-5 dark:hidden"/><x-icon name="sun" class="size-5 hidden dark:block"/></button>
            <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="btn-ghost btn-sm">{{ app()->getLocale() === 'bn' ? 'EN' : 'বাং' }}</a>
        </header>
        <main class="max-w-6xl mx-auto px-3 md:px-6 py-5 page-enter">
            <div class="mb-3"><x-flash/></div>
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
