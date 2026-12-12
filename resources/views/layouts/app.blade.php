@php
    $user = auth()->user();
    $chamber = chamber();
    $can = fn ($p) => $user && $user->hasPerm($p);
    $nav = array_values(array_filter([
        ['route' => 'dashboard', 'icon' => 'home', 'label' => __('Dashboard'), 'show' => true],
        ['route' => 'clients.index', 'icon' => 'users', 'label' => __('Clients'), 'show' => $can('clients.view')],
        ['route' => 'cases.index', 'icon' => 'briefcase', 'label' => __('Cases'), 'show' => $can('cases.view')],
        ['route' => 'hearings.index', 'icon' => 'gavel', 'label' => __('Hearings'), 'show' => $can('hearings.view')],
        ['route' => 'calendar', 'icon' => 'calendar', 'label' => __('Calendar'), 'show' => $can('hearings.view')],
        ['route' => 'notes.index', 'icon' => 'note', 'label' => __('Daily notes'), 'show' => $can('notes.manage')],
        ['route' => 'tasks.index', 'icon' => 'check-circle', 'label' => __('Tasks'), 'show' => true],
        ['route' => 'documents.index', 'icon' => 'folder', 'label' => __('Documents'), 'show' => $can('documents.view')],
        ['route' => 'accounts.index', 'icon' => 'money', 'label' => __('Fees & accounts'), 'show' => $can('accounts.view')],
        ['route' => 'drafts.index', 'icon' => 'file', 'label' => __('Drafts'), 'show' => $can('drafts.manage')],
        ['route' => 'messages.index', 'icon' => 'message', 'label' => __('SMS & WhatsApp'), 'show' => $can('messages.send')],
        ['route' => 'reports.index', 'icon' => 'chart', 'label' => __('Reports'), 'show' => $can('reports.view')],
        ['route' => 'lawyers.index', 'icon' => 'scale', 'label' => __('Lawyers directory'), 'show' => true],
        ['route' => 'settings.edit', 'icon' => 'settings', 'label' => __('Settings'), 'show' => $can('settings.manage')],
    ], fn ($i) => $i['show']));
    $bottom = [
        ['route' => 'dashboard', 'icon' => 'home', 'label' => __('Home'), 'match' => 'dashboard'],
        ['route' => 'clients.index', 'icon' => 'users', 'label' => __('Clients'), 'match' => 'clients.*'],
        ['route' => 'cases.index', 'icon' => 'briefcase', 'label' => __('Cases'), 'match' => 'cases.*'],
        ['route' => 'hearings.index', 'icon' => 'gavel', 'label' => __('Hearings'), 'match' => 'hearings.*'],
        ['route' => 'more', 'icon' => 'grid', 'label' => __('More'), 'match' => 'more'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-screen" x-data="appShell()" x-init="init()">
    <div class="flex min-h-screen">
        {{-- Sidebar (desktop) --}}
        <aside class="hidden lg:flex lg:flex-col w-64 shrink-0 border-r border-line bg-surface sticky top-0 h-screen no-print">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 h-16 border-b border-line">
                @if ($site['logo'])<img src="{{ public_upload_url($site['logo']) }}" alt="" class="h-9 w-auto max-w-[3rem] object-contain">@else<span class="grid place-items-center size-9 rounded-xl bg-primary text-white"><x-icon name="scale"/></span>@endif
                <span class="min-w-0"><span class="block font-heading font-bold leading-tight truncate">{{ $site['name'] }}</span><span class="block text-xs text-muted truncate">{{ $chamber?->name }}</span></span>
            </a>
            <nav class="flex-1 overflow-y-auto p-3 space-y-0.5">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs(\Illuminate\Support\Str::before($item['route'], '.').'*'); @endphp
                    <a href="{{ route($item['route']) }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-[0.95rem] {{ $active ? 'bg-primary text-white font-semibold' : 'text-ink hover:bg-surface-2' }}">
                        <x-icon :name="$item['icon']" class="size-5 shrink-0"/> {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
            <div class="p-3 border-t border-line text-xs text-muted">
                @if ($chamber && $chamber->plan)
                    <a href="{{ route('subscription.show') }}" class="block hover:text-primary">{{ $chamber->plan->name }} · {{ $chamber->subscription_ends_at ? __('expires :date', ['date' => bdate($chamber->subscription_ends_at)]) : __('no expiry') }}</a>
                @endif
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Top bar --}}
            <header class="sticky top-0 z-20 bg-surface/90 backdrop-blur border-b border-line no-print">
                @if ($site['header_image'])<div class="h-1.5" style="background:url('{{ public_upload_url($site['header_image']) }}') center/cover"></div>@endif
                <div class="flex items-center gap-2 px-3 md:px-5 h-14">
                    <a href="{{ route('dashboard') }}" class="lg:hidden flex items-center gap-2 min-w-0">
                        @if ($site['logo'])<img src="{{ public_upload_url($site['logo']) }}" alt="" class="h-8 w-auto max-w-[2.5rem] object-contain">@else<span class="grid place-items-center size-8 rounded-lg bg-primary text-white"><x-icon name="scale" class="size-4"/></span>@endif
                        <span class="font-heading font-bold truncate max-w-[9rem]">{{ $site['name'] }}</span>
                    </a>
                    <form action="{{ route('search') }}" class="hidden md:block flex-1 max-w-md relative" x-data="globalSearch('{{ route('search') }}')" @click.outside="open=false">
                        <x-icon name="search" class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted"/>
                        <input name="q" x-model="q" @input.debounce.300ms="run()" @focus="open = results.length > 0" class="input !py-2 pl-9" placeholder="{{ __('Search clients, cases, mobile…') }}" autocomplete="off">
                        <div x-show="open" x-cloak class="absolute mt-1 w-full card p-1 max-h-80 overflow-y-auto">
                            <template x-for="r in results"><a :href="r.url" class="block px-3 py-2 rounded-lg hover:bg-surface-2 text-sm"><span class="badge-gray mr-1" x-text="r.type"></span><span x-text="r.title"></span><span class="block text-xs text-muted" x-text="r.sub"></span></a></template>
                        </div>
                    </form>
                    <div class="flex-1 md:hidden"></div>
                    <a href="{{ route('search') }}" class="md:hidden btn-ghost !p-2" aria-label="{{ __('Search') }}"><x-icon name="search"/></a>

                    @if ($theme['show_font_controls'] ?? true)
                    <div class="hidden sm:flex items-center rounded-xl border border-line overflow-hidden text-sm" title="{{ __('Font size') }}">
                        <button type="button" class="px-2 py-1 hover:bg-surface-2" @click="fontScale(-1)">A-</button>
                        <button type="button" class="px-2 py-1 hover:bg-surface-2 border-x border-line" @click="fontScale(0)">A</button>
                        <button type="button" class="px-2 py-1 hover:bg-surface-2" @click="fontScale(1)">A+</button>
                    </div>
                    @endif
                    @if ($theme['show_dark_toggle'] ?? true)
                    <button type="button" class="btn-ghost !p-2" @click="toggleDark()" aria-label="{{ __('Dark mode') }}"><x-icon name="moon" class="size-5 dark:hidden"/><x-icon name="sun" class="size-5 hidden dark:block"/></button>
                    @endif
                    <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="btn-ghost !px-2 !py-1.5 text-sm" title="{{ __('Language') }}">{{ app()->getLocale() === 'bn' ? 'EN' : 'বাং' }}</a>

                    <div class="relative" x-data="bell('{{ route('notifications.feed') }}', '{{ route('notifications.read') }}')" x-init="load()" @click.outside="open=false">
                        <button type="button" class="btn-ghost !p-2 relative" @click="toggle()" aria-label="{{ __('Notifications') }}">
                            <x-icon name="bell"/>
                            <span x-show="unread > 0" x-cloak class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-[11px] grid place-items-center" x-text="window.cdNum(unread)"></span>
                        </button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 max-w-[92vw] card p-2 z-40">
                            <div class="flex items-center justify-between px-2 py-1"><span class="font-semibold">{{ __('Notifications') }}</span><a href="{{ route('notifications.index') }}" class="link text-sm">{{ __('See all') }}</a></div>
                            <template x-if="!items.length"><p class="text-sm text-muted p-3">{{ __('No notifications yet.') }}</p></template>
                            <template x-for="n in items" :key="n.id">
                                <a :href="n.url || '{{ route('notifications.index') }}'" class="block px-2 py-2 rounded-lg hover:bg-surface-2" :class="n.read ? '' : 'bg-primary/5'">
                                    <span class="block text-sm font-semibold" x-text="n.title"></span>
                                    <span class="block text-xs text-muted line-clamp-2" x-text="n.body"></span>
                                    <span class="block text-[11px] text-muted mt-0.5" x-text="n.time"></span>
                                </a>
                            </template>
                        </div>
                    </div>

                    <div class="relative" x-data="{ open: false }" @click.outside="open=false">
                        <button type="button" @click="open=!open" class="flex items-center gap-2 rounded-xl px-1.5 py-1 hover:bg-surface-2">
                            @if ($user->avatar)<img src="{{ public_upload_url($user->avatar) }}" class="size-8 rounded-full object-cover" alt="">@else<span class="grid place-items-center size-8 rounded-full bg-secondary text-white font-bold">{{ mb_substr($user->name, 0, 1) }}</span>@endif
                            <x-icon name="chevron-down" class="size-4 hidden sm:block"/>
                        </button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-60 card p-1.5 z-40 text-sm">
                            <div class="px-3 py-2 border-b border-line mb-1"><p class="font-semibold">{{ $user->name }}</p><p class="text-xs text-muted">{{ __(\App\Models\User::ROLE_LABELS[$user->role] ?? $user->role) }}</p></div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2"><x-icon name="user" class="size-4"/> {{ __('My profile') }}</a>
                            @if ($user->isOwner())<a href="{{ route('team.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2"><x-icon name="users" class="size-4"/> {{ __('Team members') }}</a>
                            <a href="{{ route('subscription.show') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2"><x-icon name="star" class="size-4"/> {{ __('Subscription') }}</a>@endif
                            <a href="{{ route('numerals.switch', \App\Support\Bangla::numerals() === 'bn' ? 'en' : 'bn') }}" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2"><x-icon name="type" class="size-4"/> {{ \App\Support\Bangla::numerals() === 'bn' ? __('Use English numerals (123)') : __('Use Bangla numerals (১২৩)') }}</a>
                            <button type="button" @click="$dispatch('enable-push')" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2"><x-icon name="bell" class="size-4"/> {{ __('Enable push notifications') }}</button>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-surface-2 text-red-600"><x-icon name="logout" class="size-4"/> {{ __('Log out') }}</button></form>
                        </div>
                    </div>
                </div>
            </header>

            @if ($chamber && $chamber->daysLeft() !== null && $chamber->daysLeft() <= 5)
                <div class="bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200 text-sm px-4 py-2 text-center no-print">
                    {{ $chamber->daysLeft() <= 0 ? __('Your subscription has ended.') : __('Your subscription ends in :days days.', ['days' => num($chamber->daysLeft())]) }}
                    <a href="{{ route('subscription.show') }}" class="font-bold underline">{{ __('Renew now') }}</a>
                </div>
            @endif

            <main class="flex-1 w-full max-w-6xl mx-auto px-3 md:px-6 py-4 md:py-6 pb-28 lg:pb-8 page-enter" id="main">
                <div class="mb-3"><x-flash/></div>
                @yield('content')
            </main>

            <footer class="hidden lg:block border-t border-line text-xs text-muted px-6 py-4 no-print">
                @include('partials.footer-line')
            </footer>
        </div>
    </div>

    {{-- Bottom navigation (mobile) --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-surface/95 backdrop-blur border-t border-line pb-[env(safe-area-inset-bottom)] no-print">
        <div class="grid grid-cols-5">
            @foreach ($bottom as $b)
                @php $active = request()->routeIs($b['match']); @endphp
                <a href="{{ route($b['route']) }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] {{ $active ? 'text-primary font-bold' : 'text-muted' }}">
                    <span class="grid place-items-center h-7 w-12 rounded-full {{ $active ? 'bg-primary/12' : '' }}"><x-icon :name="$b['icon']" class="size-5"/></span>{{ $b['label'] }}
                </a>
            @endforeach
        </div>
    </nav>

    <div x-show="loading" x-cloak class="fixed top-0 inset-x-0 h-0.5 z-50 bg-secondary animate-pulse"></div>
    @stack('scripts')
</body>
</html>
