@extends('layouts.admin', ['title' => __('Send log')])
@section('content')
<x-page-header :title="__('Send log')" :back="route('admin.messaging.edit')"/>
<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Chamber') }}</th><th>{{ __('To') }}</th><th>{{ __('Type') }}</th><th>{{ __('Message') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
            @forelse ($logs as $m)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ bdate($m->created_at) }}<br>{{ $m->created_at->format('h:i A') }}</td>
                    <td>{{ $m->chamber?->name ?? '—' }}</td>
                    <td>{{ num($m->to) }}<div class="text-xs text-muted">{{ $m->channel === 'whatsapp' ? 'WhatsApp' : 'SMS' }}</div></td>
                    <td class="text-xs">{{ $m->type }}</td>
                    <td class="max-w-md text-xs">{{ \Illuminate\Support\Str::limit($m->message, 140) }}@if ($m->error)<div class="text-red-600">{{ $m->error }}</div>@endif</td>
                    <td><span class="badge {{ ['sent' => 'badge-green', 'delivered' => 'badge-green', 'failed' => 'badge-red', 'scheduled' => 'badge-blue', 'pending' => 'badge-amber'][$m->status] ?? 'badge-gray' }}">{{ __(ucfirst($m->status)) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="message" :text="__('No messages yet.')"/></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $logs->links() }}
@endsection
