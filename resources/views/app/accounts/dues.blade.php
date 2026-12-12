@extends('layouts.app', ['title' => __('Dues receivable')])
@section('content')
<x-page-header :title="__('Dues receivable')" :subtitle="__('Total due').': '.money($total)" :back="route('accounts.index')"/>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Case') }}</th><th>{{ __('Client') }}</th><th class="text-end">{{ __('Agreed fee') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($cases as $c)
                <tr>
                    <td><a class="link" href="{{ route('cases.show', [$c, 'tab' => 'accounts']) }}">{{ $c->case_no }}</a><div class="text-xs text-muted">{{ $c->courtLabel() }}</div></td>
                    <td>{{ $c->client?->name }}<div class="text-xs text-muted">{{ num($c->client?->mobile) }}</div></td>
                    <td class="text-end">{{ money($c->agreed_fee) }}</td>
                    <td class="text-end">{{ money($c->payments_sum_amount) }}</td>
                    <td class="text-end font-semibold text-red-700 dark:text-red-400">{{ money($c->due) }}</td>
                    <td class="whitespace-nowrap text-end">
                        @if ($c->client?->mobile && auth()->user()->hasPerm('messages.send'))
                            <a class="btn-ghost btn-sm" href="{{ route('cases.show', [$c, 'tab' => 'messages']) }}" title="{{ __('Send reminder') }}"><x-icon name="message" class="size-4"/></a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="check-circle" :text="__('No dues. Every agreed fee is paid.')"/></td></tr>
            @endforelse
            </tbody>
            @if ($cases->count())
            <tfoot><tr><th colspan="4" class="text-end">{{ __('Total due') }}</th><th class="text-end">{{ money($total) }}</th><th></th></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
