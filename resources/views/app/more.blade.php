@extends('layouts.app', ['title' => __('More')])
@section('content')
@php
    $u = auth()->user();
    $groups = [
        __('Work') => [
            ['calendar', __('Calendar'), 'calendar', $u->hasPerm('hearings.view')],
            ['notes.index', __('Daily notes'), 'note', $u->hasPerm('notes.manage')],
            ['tasks.index', __('Tasks'), 'check-circle', true],
            ['documents.index', __('Documents'), 'folder', $u->hasPerm('documents.view')],
            ['documents.scan', __('Scan document'), 'camera', $u->hasPerm('documents.manage')],
            ['drafts.index', __('Drafts'), 'file', $u->hasPerm('drafts.manage')],
            ['lawyers.index', __('Lawyers directory'), 'scale', true],
            ['courts.index', __('Courts'), 'building', true],
        ],
        __('Money & messages') => [
            ['accounts.index', __('Fees & accounts'), 'money', $u->hasPerm('accounts.view')],
            ['accounts.dues', __('Dues'), 'receipt', $u->hasPerm('accounts.view')],
            ['messages.index', __('SMS & WhatsApp'), 'message', $u->hasPerm('messages.send')],
            ['reports.index', __('Reports'), 'chart', $u->hasPerm('reports.view')],
        ],
        __('Chamber') => [
            ['settings.edit', __('Settings'), 'settings', $u->hasPerm('settings.manage')],
            ['team.index', __('Team members'), 'users', $u->hasPerm('users.manage')],
            ['import.index', __('Import from Excel'), 'upload', $u->hasPerm('clients.manage')],
            ['backup.download', __('Download backup'), 'download', $u->hasPerm('backup.download')],
            ['activity.index', __('Activity log'), 'history', $u->isOwner()],
            ['subscription.show', __('Subscription'), 'star', $u->isOwner()],
            ['notifications.index', __('Notifications'), 'bell', true],
            ['profile.edit', __('My profile'), 'user', true],
        ],
    ];
@endphp
<h1 class="page-title mb-4">{{ __('More') }}</h1>
@foreach ($groups as $group => $items)
    <h2 class="text-sm font-semibold text-muted mb-2 mt-4">{{ $group }}</h2>
    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
        @foreach ($items as [$route, $label, $icon, $show])
            @if ($show)
            <a href="{{ route($route) }}" class="card p-3 flex flex-col items-center gap-2 text-center hover:-translate-y-0.5 transition">
                <span class="grid place-items-center size-11 rounded-xl bg-primary/10 text-primary"><x-icon :name="$icon"/></span>
                <span class="text-xs font-semibold leading-tight">{{ $label }}</span>
            </a>
            @endif
        @endforeach
    </div>
@endforeach
<div class="card card-pad mt-6 flex flex-wrap gap-2 items-center">
    <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="btn-outline btn-sm"><x-icon name="globe" class="size-4"/> {{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</a>
    <a href="{{ route('numerals.switch', \App\Support\Bangla::numerals() === 'bn' ? 'en' : 'bn') }}" class="btn-outline btn-sm">{{ \App\Support\Bangla::numerals() === 'bn' ? '123' : '১২৩' }}</a>
    <button type="button" class="btn-outline btn-sm" @click="toggleDark()"><x-icon name="moon" class="size-4"/> {{ __('Dark mode') }}</button>
    @if ($theme['show_font_controls'] ?? true)
        <span class="btn-outline btn-sm !p-0 overflow-hidden"><button type="button" class="px-3 py-1.5" @click="fontScale(-1)">A-</button><button type="button" class="px-3 py-1.5 border-x border-line" @click="fontScale(0)">A</button><button type="button" class="px-3 py-1.5" @click="fontScale(1)">A+</button></span>
    @endif
    <form method="POST" action="{{ route('logout') }}" class="ml-auto">@csrf<button class="btn-ghost btn-sm text-red-600"><x-icon name="logout" class="size-4"/> {{ __('Log out') }}</button></form>
</div>
@endsection
