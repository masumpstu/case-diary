@extends('layouts.app', ['title' => __('Fees & accounts')])
@section('content')
@php
    $u = auth()->user();
    $manage = $u->hasPerm('accounts.manage');
    $income = $payments->sum('amount');
    $spent = $expenses->sum('amount');
@endphp
<x-page-header :title="__('Fees & accounts')" :subtitle="bdate($from).' – '.bdate($to)">
    <x-slot:actions>
        <a href="{{ route('accounts.dues') }}" class="btn-outline btn-sm"><x-icon name="alert" class="size-4"/> {{ __('Dues') }}</a>
        <a href="{{ route('reports.income', ['from' => $from, 'to' => $to]) }}" class="btn-outline btn-sm"><x-icon name="chart" class="size-4"/> {{ __('Income report') }}</a>
    </x-slot:actions>
</x-page-header>

<form method="GET" class="card card-pad mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <button class="btn-primary">{{ __('Show') }}</button>
    <div class="flex flex-wrap gap-1">
        <a class="chip" href="?from={{ today()->toDateString() }}&to={{ today()->toDateString() }}">{{ __('Today') }}</a>
        <a class="chip" href="?from={{ today()->startOfMonth()->toDateString() }}&to={{ today()->toDateString() }}">{{ __('This month') }}</a>
        <a class="chip" href="?from={{ today()->subMonthNoOverflow()->startOfMonth()->toDateString() }}&to={{ today()->subMonthNoOverflow()->endOfMonth()->toDateString() }}">{{ __('Last month') }}</a>
        <a class="chip" href="?from={{ today()->startOfYear()->toDateString() }}&to={{ today()->toDateString() }}">{{ __('This year') }}</a>
    </div>
</form>

<div class="mb-4 grid grid-cols-3 gap-3">
    <div class="card card-pad"><div class="text-sm text-muted">{{ __('Income') }}</div><div class="stat-num text-green-700 dark:text-green-400">{{ money($income) }}</div></div>
    <div class="card card-pad"><div class="text-sm text-muted">{{ __('Expenses') }}</div><div class="stat-num text-red-700 dark:text-red-400">{{ money($spent) }}</div></div>
    <div class="card card-pad"><div class="text-sm text-muted">{{ __('Net') }}</div><div class="stat-num">{{ money($income - $spent) }}</div></div>
</div>

<div class="grid gap-4 lg:grid-cols-3" x-data="{ tab: 'payments' }">
    <div class="space-y-3 lg:col-span-2">
        <div class="tabs">
            <button type="button" class="tab" :class="tab==='payments' && 'tab-active'" @click="tab='payments'">{{ __('Fees received') }} ({{ num($payments->count()) }})</button>
            <button type="button" class="tab" :class="tab==='expenses' && 'tab-active'" @click="tab='expenses'">{{ __('Expenses') }} ({{ num($expenses->count()) }})</button>
        </div>
        <div x-show="tab==='payments'" class="card">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Receipt') }}</th><th>{{ __('Case') }} / {{ __('Client') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td>{{ bdate($p->paid_at) }}</td>
                            <td><a class="link" href="{{ route('payments.receipt', $p) }}" target="_blank">{{ $p->receipt_no }}</a></td>
                            <td>@if ($p->legalCase)<a class="link" href="{{ route('cases.show', $p->legalCase) }}">{{ $p->legalCase->case_no }}</a>@endif<div class="text-xs text-muted">{{ $p->client?->name }}</div></td>
                            <td>{{ __(\App\Models\Payment::METHODS[$p->method] ?? $p->method) }}</td>
                            <td class="text-end font-semibold">{{ money($p->amount) }}</td>
                            <td class="whitespace-nowrap text-end">
                                <a class="btn-ghost btn-sm" href="{{ route('payments.receipt', [$p, 'format' => 'pdf']) }}" title="PDF"><x-icon name="download" class="size-4"/></a>
                                @if ($manage)<x-delete-button :action="route('payments.destroy', $p)" label="" class="btn-ghost btn-sm"/>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="money" :text="__('No fees received in this period.')"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div x-show="tab==='expenses'" x-cloak class="card">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Category') }}</th><th>{{ __('Case') }}</th><th>{{ __('Note') }}</th><th class="text-end">{{ __('Amount') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($expenses as $e)
                        <tr>
                            <td>{{ bdate($e->spent_at) }}</td>
                            <td>{{ __(\App\Models\Expense::CATEGORIES[$e->category] ?? $e->category) }}</td>
                            <td>@if ($e->legalCase)<a class="link" href="{{ route('cases.show', $e->legalCase) }}">{{ $e->legalCase->case_no }}</a>@endif</td>
                            <td>{{ $e->note }}</td>
                            <td class="text-end font-semibold">{{ money($e->amount) }}</td>
                            <td class="text-end">@if ($manage)<x-delete-button :action="route('expenses.destroy', $e)" label="" class="btn-ghost btn-sm"/>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="receipt" :text="__('No expenses in this period.')"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($manage)
    <div class="space-y-4">
        <form method="POST" action="{{ route('payments.store') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Receive fee') }}</h2>
            <x-case-select required/>
            <x-field name="amount" type="number" :label="__('Amount')" required min="1" step="0.01"/>
            <x-field name="method" type="select" :label="__('Method')" :options="collect(\App\Models\Payment::METHODS)->map(fn ($l) => __($l))->all()" value="cash"/>
            <x-field name="paid_at" type="date" :label="__('Date')" :value="today()->toDateString()" required/>
            <x-field name="note" :label="__('Note')"/>
            <button class="btn-primary w-full">{{ __('Save & make receipt') }}</button>
        </form>
        <form method="POST" action="{{ route('expenses.store') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Add expense') }}</h2>
            <x-field name="category" type="select" :label="__('Category')" :options="collect(\App\Models\Expense::CATEGORIES)->map(fn ($l) => __($l))->all()" value="court_fee"/>
            <x-field name="amount" type="number" :label="__('Amount')" required min="1" step="0.01"/>
            <x-field name="spent_at" type="date" :label="__('Date')" :value="today()->toDateString()" required/>
            <x-case-select :label="__('Case (optional)')"/>
            <x-field name="note" :label="__('Note')"/>
            <button class="btn-outline w-full">{{ __('Save expense') }}</button>
        </form>
    </div>
    @endif
</div>
@endsection
