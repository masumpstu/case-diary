@extends('layouts.app', ['title' => __('Activity log')])
@section('content')
<x-page-header :title="__('Activity log')" :subtitle="__('Who did what in your chamber')"/>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Details') }}</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ bdate($log->created_at) }} <span class="text-muted">{{ $log->created_at->format('h:i A') }}</span></td>
                    <td>{{ $log->user?->name ?? __('System') }}</td>
                    <td><span class="badge {{ ['created' => 'badge-green', 'updated' => 'badge-blue', 'deleted' => 'badge-red'][$log->action] ?? 'badge-gray' }}">{{ __(ucfirst($log->action)) }}</span></td>
                    <td>{{ $log->description }}</td>
                    <td class="text-xs text-muted">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="history" :text="__('No activity yet.')"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $logs->links() }}
@endsection
