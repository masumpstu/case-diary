@extends('layouts.admin', ['title' => __('Packages')])
@section('content')
<x-page-header :title="__('Packages')">
    <x-slot:actions><a href="{{ route('admin.plans.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('New package') }}</a></x-slot:actions>
</x-page-header>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Package') }}</th><th>{{ __('Type') }}</th><th>{{ __('Price') }}</th><th>{{ __('Days') }}</th><th>{{ __('Limits') }}</th><th>{{ __('Chambers') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($plans as $p)
                <tr>
                    <td class="font-semibold">{{ $p->displayName() }} @unless ($p->is_active)<span class="badge badge-gray">{{ __('Hidden') }}</span>@endunless @if ($p->is_default_trial)<span class="badge badge-blue">{{ __('Default trial') }}</span>@endif</td>
                    <td>{{ __(ucfirst($p->type)) }}</td>
                    <td>{{ money($p->price) }}</td>
                    <td>{{ num($p->duration_days) }}</td>
                    <td class="text-xs">{{ __('Cases') }}: {{ $p->max_cases ? num($p->max_cases) : '∞' }} · {{ __('Storage') }}: {{ $p->max_storage_mb ? num($p->max_storage_mb).' MB' : '∞' }} · {{ __('Users') }}: {{ $p->max_users ? num($p->max_users) : '∞' }} · SMS: {{ num($p->sms_credits) }}</td>
                    <td>{{ num($p->chambers_count) }}</td>
                    <td class="whitespace-nowrap text-end">
                        <a href="{{ route('admin.plans.edit', $p) }}" class="btn-ghost btn-sm"><x-icon name="edit" class="size-4"/></a>
                        @if (! $p->chambers_count)<x-delete-button :action="route('admin.plans.destroy', $p)"/>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
