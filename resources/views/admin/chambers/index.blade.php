@extends('layouts.admin', ['title' => __('Chambers')])
@section('content')
<x-page-header :title="__('Chambers')">
    <x-slot:actions><a href="{{ route('admin.chambers.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('Add chamber') }}</a></x-slot:actions>
</x-page-header>
<form method="GET" class="card card-pad mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ $q }}" class="input flex-1" placeholder="{{ __('Search name, phone or email…') }}">
    <select name="status" class="input w-auto" onchange="this.form.submit()">
        <option value="">{{ __('All') }}</option>
        @foreach (['trial', 'active', 'suspended', 'expired'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __(ucfirst($s)) }}</option>@endforeach
    </select>
</form>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Chamber') }}</th><th>{{ __('Owner') }}</th><th>{{ __('Package') }}</th><th>{{ __('Status') }}</th><th>{{ __('Ends') }}</th><th>SMS</th><th></th></tr></thead>
            <tbody>
            @forelse ($chambers as $c)
                <tr>
                    <td><a class="link font-semibold" href="{{ route('admin.chambers.show', $c) }}">{{ $c->name }}</a><div class="text-xs text-muted">{{ num($c->phone) }}</div></td>
                    <td>{{ $c->owner?->name }}<div class="text-xs text-muted">{{ $c->owner?->email }}</div></td>
                    <td>{{ $c->plan?->displayName() }}</td>
                    <td><x-chamber-status :status="$c->status"/></td>
                    <td>{{ $c->subscription_ends_at ? bdate($c->subscription_ends_at) : '—' }}</td>
                    <td>{{ num($c->sms_balance) }}</td>
                    <td class="text-end"><a class="btn-ghost btn-sm" href="{{ route('admin.chambers.edit', $c) }}"><x-icon name="edit" class="size-4"/></a></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="building" :text="__('No chambers found.')"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $chambers->links() }}
@endsection
