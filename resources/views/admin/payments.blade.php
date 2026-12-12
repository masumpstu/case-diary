@extends('layouts.admin', ['title' => __('Payments')])
@section('content')
<x-page-header :title="__('Subscription payments')"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <div class="flex flex-wrap gap-2">
            @foreach (['' => __('All'), 'pending' => __('Pending'), 'approved' => __('Approved'), 'rejected' => __('Rejected')] as $k => $l)
                <a href="?status={{ $k }}" class="chip {{ request('status', '') === $k ? 'chip-active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
        <div class="card">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Chamber') }}</th><th>{{ __('Package') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Transaction') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td>{{ bdate($p->created_at) }}</td>
                            <td><a class="link" href="{{ route('admin.chambers.show', $p->chamber_id) }}">{{ $p->chamber?->name }}</a></td>
                            <td>{{ $p->plan?->displayName() }}</td>
                            <td>{{ money($p->amount) }}</td>
                            <td class="text-xs">{{ $p->method }} · {{ $p->trx_id }}@if ($p->sender_number)<br>{{ __('From') }} {{ $p->sender_number }}@endif</td>
                            <td><x-chamber-status :status="$p->status"/></td>
                            <td class="whitespace-nowrap">
                                @if ($p->status === 'pending')
                                    <form method="POST" action="{{ route('admin.payments.approve', $p) }}" class="inline">@csrf<button class="btn-primary btn-sm">{{ __('Approve') }}</button></form>
                                    <form method="POST" action="{{ route('admin.payments.reject', $p) }}" class="inline">@csrf<button class="btn-ghost btn-sm text-red-600">{{ __('Reject') }}</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty icon="money" :text="__('No payments.')"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        {{ $payments->links() }}
    </div>
    <form method="POST" action="{{ route('admin.payments.store') }}" class="card card-pad h-fit space-y-3">
        @csrf
        <h2 class="card-title">{{ __('Record a payment') }}</h2>
        <p class="hint">{{ __('Recording a payment approves it and extends the chamber package.') }}</p>
        <x-field name="chamber_id" type="select" :label="__('Chamber')" :options="$chambers->pluck('name', 'id')->all()" required/>
        <x-field name="plan_id" type="select" :label="__('Package')" :options="$plans->mapWithKeys(fn ($p) => [$p->id => $p->displayName().' · '.money($p->price)])->all()" required/>
        <x-field name="amount" type="number" step="0.01" :label="__('Amount')" required/>
        <x-field name="method" type="select" :label="__('Method')" :options="['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => __('Bank'), 'cash' => __('Cash')]"/>
        <x-field name="trx_id" :label="__('Transaction ID')"/>
        <x-field name="note" :label="__('Note')"/>
        <button class="btn-primary w-full">{{ __('Save') }}</button>
    </form>
</div>
@endsection
