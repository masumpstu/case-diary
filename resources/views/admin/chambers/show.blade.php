@extends('layouts.admin', ['title' => $chamber->name])
@section('content')
<x-page-header :title="$chamber->name" :subtitle="$chamber->owner_name" :back="route('admin.chambers.index')">
    <x-slot:actions>
        <x-chamber-status :status="$chamber->status"/>
        <a href="{{ route('admin.chambers.edit', $chamber) }}" class="btn-outline btn-sm"><x-icon name="edit" class="size-4"/> {{ __('Edit') }}</a>
    </x-slot:actions>
</x-page-header>
<div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
    <x-stat :label="__('Cases')" :value="num($stats['cases'])" icon="briefcase"/>
    <x-stat :label="__('Clients')" :value="num($stats['clients'])" icon="users"/>
    <x-stat :label="__('Hearings')" :value="num($stats['hearings'])" icon="gavel"/>
    <x-stat :label="__('SMS sent')" :value="num($stats['sms_sent'])" icon="message"/>
</div>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card card-pad space-y-1 text-sm">
        <h2 class="card-title mb-2">{{ __('Details') }}</h2>
        <div><span class="text-muted">{{ __('Package') }}:</span> {{ $chamber->plan?->displayName() ?? '—' }}</div>
        <div><span class="text-muted">{{ __('Valid until') }}:</span> {{ $chamber->subscription_ends_at ? bdate($chamber->subscription_ends_at) : '—' }}</div>
        <div><span class="text-muted">{{ __('SMS balance') }}:</span> {{ num($chamber->sms_balance) }}</div>
        <div><span class="text-muted">{{ __('Storage') }}:</span> {{ human_bytes($chamber->storage_used) }}</div>
        <div><span class="text-muted">{{ __('Mobile') }}:</span> {{ num($chamber->phone) }}</div>
        <div><span class="text-muted">{{ __('Email') }}:</span> {{ $chamber->email }}</div>
        <div><span class="text-muted">{{ __('Address') }}:</span> {{ $chamber->address }}</div>
        <div><span class="text-muted">{{ __('Joined') }}:</span> {{ bdate($chamber->created_at) }}</div>
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.chambers.status', $chamber) }}" class="card card-pad space-y-2">
            @csrf
            <h2 class="card-title">{{ __('Access') }}</h2>
            @if ($chamber->status === 'suspended')
                <input type="hidden" name="status" value="active"><button class="btn-primary w-full">{{ __('Activate') }}</button>
            @else
                <input type="hidden" name="status" value="suspended"><button class="btn-danger w-full">{{ __('Suspend') }}</button>
            @endif
        </form>
        <form method="POST" action="{{ route('admin.chambers.plan', $chamber) }}" class="card card-pad space-y-2">
            @csrf
            <h2 class="card-title">{{ __('Change package') }}</h2>
            <select name="plan_id" class="input">@foreach ($plans as $p)<option value="{{ $p->id }}" @selected($chamber->plan_id === $p->id)>{{ $p->displayName() }} · {{ money($p->price) }}</option>@endforeach</select>
            <p class="hint">{{ __('Starts a new period today and adds the package SMS.') }}</p>
            <button class="btn-outline w-full">{{ __('Apply package') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.chambers.sms', $chamber) }}" class="card card-pad space-y-2">
            @csrf
            <h2 class="card-title">{{ __('Add SMS credit') }}</h2>
            <input type="number" name="credits" class="input" placeholder="500" required>
            <button class="btn-outline w-full">{{ __('Add') }}</button>
        </form>
    </div>
    <div class="space-y-4">
        <div class="card">
            <div class="card-pad pb-0"><h2 class="card-title">{{ __('Users') }}</h2></div>
            <ul class="divide-y divide-line">@foreach ($chamber->users as $u)<li class="px-4 py-2 text-sm"><b>{{ $u->name }}</b> · {{ $u->roleLabel() }}<div class="text-muted">{{ $u->email }}</div></li>@endforeach</ul>
        </div>
        <div class="card">
            <div class="card-pad pb-0"><h2 class="card-title">{{ __('Payments') }}</h2></div>
            <ul class="divide-y divide-line">
                @forelse ($chamber->payments as $p)
                    <li class="flex justify-between gap-2 px-4 py-2 text-sm"><span>{{ bdate($p->created_at) }} · {{ $p->plan?->displayName() }}</span><span>{{ money($p->amount) }} <x-chamber-status :status="$p->status"/></span></li>
                @empty
                    <li class="px-4 py-3 text-sm text-muted">{{ __('No payments yet.') }}</li>
                @endforelse
            </ul>
        </div>
        <form method="POST" action="{{ route('admin.chambers.destroy', $chamber) }}" class="card card-pad space-y-2 border border-red-200" onsubmit="return confirm(@js(__('Delete this chamber and all its data forever?')))">
            @csrf @method('DELETE')
            <h2 class="card-title text-red-700">{{ __('Delete chamber') }}</h2>
            <p class="hint">{{ __('Type the chamber number to confirm') }}: <b>{{ $chamber->id }}</b></p>
            <input name="confirm" class="input" required>
            <button class="btn-danger w-full">{{ __('Delete forever') }}</button>
        </form>
    </div>
</div>
@endsection
