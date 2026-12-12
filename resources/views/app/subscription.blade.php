@extends('layouts.app', ['title' => __('Subscription')])
@section('content')
@php
    $plan = $chamber->plan;
    $days = $chamber->daysLeft();
    $bars = [
        [__('Cases'), $usage['cases'], $plan?->max_cases, fn ($n) => num($n)],
        [__('Team members'), $usage['users'], $plan?->max_users, fn ($n) => num($n)],
        [__('Storage'), $usage['storage'], $plan?->max_storage_mb ? $plan->max_storage_mb * 1048576 : null, fn ($n) => human_bytes($n)],
    ];
    $statusBadge = ['active' => 'badge-green', 'trial' => 'badge-blue', 'suspended' => 'badge-red', 'expired' => 'badge-red'][$chamber->status] ?? 'badge-gray';
@endphp
<x-page-header :title="__('Subscription')"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card card-pad space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="card-title">{{ __('Current package') }}</h2>
            <span class="badge {{ $statusBadge }}">{{ __(ucfirst($chamber->status)) }}</span>
        </div>
        <div class="font-heading text-xl">{{ $plan?->displayName() ?? __('No package') }}</div>
        @if ($chamber->subscription_ends_at)
            <p class="text-sm">{{ __('Valid until') }} <b>{{ bdate($chamber->subscription_ends_at) }}</b>
                @if ($days !== null)<span class="badge {{ $days <= 7 ? 'badge-amber' : 'badge-gray' }}">{{ $days >= 0 ? __(':n days left', ['n' => num($days)]) : __('Expired') }}</span>@endif</p>
        @endif
        <p class="text-sm">{{ __('SMS balance') }}: <b>{{ num($chamber->sms_balance) }}</b></p>
        @foreach ($bars as [$label, $used, $limit, $fmt])
            <div>
                <div class="flex justify-between text-sm"><span>{{ $label }}</span><span>{{ $fmt($used) }} / {{ $limit ? $fmt($limit) : __('Unlimited') }}</span></div>
                @if ($limit)<div class="mt-1 h-2 overflow-hidden rounded-full bg-surface-2"><div class="h-full rounded-full bg-primary" style="width: {{ min(100, round($used / max(1, $limit) * 100)) }}%"></div></div>@endif
            </div>
        @endforeach
    </div>

    <div class="space-y-4 lg:col-span-2">
        @if ($site['payment_info'])
            <div class="card card-pad">
                <h2 class="card-title">{{ __('How to pay') }}</h2>
                <div class="mt-2 whitespace-pre-line text-sm">{{ $site['payment_info'] }}</div>
            </div>
        @endif
        <div class="grid gap-4 md:grid-cols-2" x-data="{ plan: null, amount: '' }">
            @foreach ($plans as $p)
                @include('partials.plan-card', ['plan' => $p, 'highlight' => $plan?->id === $p->id, 'slot' => new \Illuminate\Support\HtmlString('<button type="button" class="btn-primary mt-4 w-full" @click="plan = '.$p->id.'; amount = \''.$p->price.'\'; $nextTick(() => $refs.payform.scrollIntoView({behavior: \'smooth\'}))">'.e(__('Choose')).'</button>')])
            @endforeach
            <form x-ref="payform" x-show="plan" x-cloak method="POST" action="{{ route('subscription.pay') }}" class="card card-pad grid gap-3 md:col-span-2 md:grid-cols-2">
                @csrf
                <h2 class="card-title md:col-span-2">{{ __('Send payment details') }}</h2>
                <input type="hidden" name="plan_id" :value="plan">
                <x-field name="method" type="select" :label="__('Paid by')" :options="['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => __('Bank'), 'cash' => __('Cash')]"/>
                <div><label class="label">{{ __('Amount') }}</label><input type="number" step="0.01" name="amount" class="input" x-model="amount" required></div>
                <x-field name="trx_id" :label="__('Transaction ID')" required/>
                <x-field name="sender_number" :label="__('Sent from number')" type="tel"/>
                <p class="hint md:col-span-2">{{ __('Your package starts as soon as the payment is checked.') }}</p>
                <div class="md:col-span-2"><button class="btn-primary">{{ __('Submit payment') }}</button></div>
            </form>
        </div>
        <div class="card">
            <div class="card-pad pb-0"><h2 class="card-title">{{ __('Payment history') }}</h2></div>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Package') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Transaction ID') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>
                    @forelse ($payments as $pay)
                        <tr>
                            <td>{{ bdate($pay->created_at) }}</td>
                            <td>{{ $pay->plan?->displayName() }}</td>
                            <td>{{ money($pay->amount) }}</td>
                            <td>{{ $pay->method }} · {{ $pay->trx_id }}</td>
                            <td><span class="badge {{ ['approved' => 'badge-green', 'rejected' => 'badge-red'][$pay->status] ?? 'badge-amber' }}">{{ __(ucfirst($pay->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">{{ __('No payments yet.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
