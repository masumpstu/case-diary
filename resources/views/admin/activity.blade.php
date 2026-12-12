@extends('layouts.admin', ['title' => __('Activity log')])
@section('content')
<x-page-header :title="__('Activity log')"/>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Chamber') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Details') }}</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ bdate($log->created_at) }} {{ $log->created_at->format('h:i A') }}</td>
                    <td>{{ $log->chamber?->name ?? '—' }}</td>
                    <td>{{ $log->user?->name ?? __('System') }}</td>
                    <td><span class="badge badge-gray">{{ __(ucfirst($log->action)) }}</span></td>
                    <td>{{ $log->description }}</td>
                    <td class="text-xs text-muted">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="history" :text="__('No activity yet.')"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $logs->links() }}
@endsection
