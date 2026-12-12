@php
    $statusClass = ['sent' => 'badge-green', 'delivered' => 'badge-green', 'failed' => 'badge-red', 'scheduled' => 'badge-blue', 'pending' => 'badge-amber', 'cancelled' => 'badge-gray'][$m->status] ?? 'badge-gray';
    $types = ['reminder_before' => __('Reminder'), 'reminder_day' => __('Day-before reminder'), 'result' => __('Result'), 'manual' => __('Manual'), 'bulk' => __('Bulk'), 'otp' => 'OTP', 'summary' => __('Summary')];
@endphp
<div class="py-2.5 border-b border-line last:border-0">
    <div class="flex items-center gap-2 flex-wrap text-xs">
        <span class="{{ $m->channel === 'whatsapp' ? 'badge bg-[#25D366]/15 text-[#128C4A]' : 'badge-gray' }}">{{ $m->channel === 'whatsapp' ? 'WhatsApp' : 'SMS' }}</span>
        <span class="badge-gray">{{ $types[$m->type] ?? $m->type }}</span>
        <span class="{{ $statusClass }}">{{ __(ucfirst($m->status)) }}</span>
        <span class="text-muted">{{ num($m->to) }}</span>
        <span class="text-muted ml-auto">{{ $m->status === 'scheduled' && $m->scheduled_at ? __('at :time', ['time' => bdate($m->scheduled_at).' '.num($m->scheduled_at->format('h:i A'))]) : ($m->sent_at ? num($m->sent_at->format('d/m/Y h:i A')) : num($m->created_at->format('d/m/Y h:i A'))) }}</span>
    </div>
    <p class="text-sm mt-1 whitespace-pre-line">{{ $m->message }}</p>
    @if ($m->status === 'failed')
        <div class="flex items-center gap-2 mt-1 flex-wrap">
            <span class="text-xs text-red-600">{{ $m->error }}</span>
            @if (auth()->user()->hasPerm('messages.send'))<form method="POST" action="{{ route('messages.retry', $m) }}">@csrf<button class="link text-xs">{{ __('Retry') }}</button></form>@endif
            @if ($m->channel === 'whatsapp' && $m->waLink())<a href="{{ $m->waLink() }}" target="_blank" class="link text-xs">{{ __('Send via WhatsApp app') }}</a>@endif
        </div>
    @endif
</div>
