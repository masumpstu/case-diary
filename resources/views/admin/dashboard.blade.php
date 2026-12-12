@extends('layouts.admin', ['title' => __('Admin dashboard')])
@section('content')
<x-page-header :title="__('Admin dashboard')"/>
<div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach ([
        [__('Chambers'), num($stats['chambers']), 'building', route('admin.chambers.index')],
        [__('Active'), num($stats['active']), 'check-circle', route('admin.chambers.index', ['status' => 'active'])],
        [__('On trial'), num($stats['trial']), 'clock', route('admin.chambers.index', ['status' => 'trial'])],
        [__('Expired / suspended'), num($stats['expired']), 'alert', route('admin.chambers.index', ['status' => 'expired'])],
        [__('Users'), num($stats['users']), 'users', null],
        [__('Cases'), num($stats['cases']), 'briefcase', null],
        [__('SMS this month'), num($stats['sms_month']), 'message', route('admin.messaging.logs')],
        [__('Revenue this month'), money($stats['revenue_month']), 'money', route('admin.payments.index')],
    ] as [$label, $value, $icon, $url])
        <x-stat :label="$label" :value="$value" :icon="$icon" :href="$url"/>
    @endforeach
</div>
<div class="grid gap-4 lg:grid-cols-2">
    <div class="card">
        <div class="card-pad flex items-center justify-between pb-0"><h2 class="card-title">{{ __('Payments waiting for approval') }}</h2><a class="link text-sm" href="{{ route('admin.payments.index', ['status' => 'pending']) }}">{{ __('All') }}</a></div>
        <ul class="divide-y divide-line">
            @forelse ($pending as $p)
                <li class="flex flex-wrap items-center gap-2 px-4 py-3">
                    <div class="min-w-0 flex-1"><a class="font-semibold link" href="{{ route('admin.chambers.show', $p->chamber_id) }}">{{ $p->chamber?->name }}</a>
                        <div class="text-sm text-muted">{{ $p->plan?->displayName() }} · {{ money($p->amount) }} · {{ $p->method }} {{ $p->trx_id }}</div></div>
                    <form method="POST" action="{{ route('admin.payments.approve', $p) }}">@csrf<button class="btn-primary btn-sm">{{ __('Approve') }}</button></form>
                    <form method="POST" action="{{ route('admin.payments.reject', $p) }}">@csrf<button class="btn-ghost btn-sm text-red-600">{{ __('Reject') }}</button></form>
                </li>
            @empty
                <li><x-empty icon="check-circle" :text="__('Nothing waiting.')"/></li>
            @endforelse
        </ul>
    </div>
    <div class="card">
        <div class="card-pad pb-0"><h2 class="card-title">{{ __('Expiring in 7 days') }}</h2></div>
        <ul class="divide-y divide-line">
            @forelse ($expiring as $c)
                <li class="flex items-center justify-between gap-2 px-4 py-3"><a class="link" href="{{ route('admin.chambers.show', $c) }}">{{ $c->name }}</a><span class="text-sm">{{ bdate($c->subscription_ends_at) }}</span></li>
            @empty
                <li><x-empty icon="calendar" :text="__('No chamber expires this week.')"/></li>
            @endforelse
        </ul>
    </div>
    <div class="card lg:col-span-2">
        <div class="card-pad flex items-center justify-between pb-0"><h2 class="card-title">{{ __('New chambers') }}</h2><a href="{{ route('admin.chambers.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('Add chamber') }}</a></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>{{ __('Chamber') }}</th><th>{{ __('Package') }}</th><th>{{ __('Status') }}</th><th>{{ __('Ends') }}</th><th>{{ __('Joined') }}</th></tr></thead>
                <tbody>
                @foreach ($latest as $c)
                    <tr><td><a class="link" href="{{ route('admin.chambers.show', $c) }}">{{ $c->name }}</a></td><td>{{ $c->plan?->displayName() }}</td><td><x-chamber-status :status="$c->status"/></td><td>{{ $c->subscription_ends_at ? bdate($c->subscription_ends_at) : '—' }}</td><td>{{ bdate($c->created_at) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
