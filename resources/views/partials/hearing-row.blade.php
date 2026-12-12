@php
    $case = $hearing->legalCase;
    $color = $hearing->colorStatus();
    $colors = ['done' => 'bg-emerald-500', 'cancelled' => 'bg-stone-400', 'pending' => 'bg-red-500', 'today' => 'bg-amber-500', 'upcoming' => 'bg-sky-500'];
    $canManage = auth()->user()->hasPerm('hearings.manage');
@endphp
<div class="flex gap-3 py-3 border-b border-line last:border-0">
    <div class="w-14 shrink-0 text-center">
        <span class="block font-heading text-xl font-bold leading-none">{{ num($hearing->hearing_date->format('d')) }}</span>
        <span class="block text-xs text-muted">{{ \Illuminate\Support\Str::of(bdate($hearing->hearing_date))->after(' ')->before(',') }}</span>
        @if ($hearing->hearing_time)<span class="block text-[11px] text-muted">{{ num($hearing->hearing_time) }}</span>@endif
    </div>
    <span class="w-1 rounded-full {{ $colors[$color] ?? 'bg-sky-500' }}"></span>
    <div class="flex-1 min-w-0">
        <a href="{{ route('cases.show', $hearing->legal_case_id) }}" class="font-semibold hover:text-primary">{{ $case?->case_no }}</a>
        @if ($case?->case_type)<span class="text-xs text-muted">· {{ $case->case_type }}</span>@endif
        <p class="text-sm text-muted truncate">{{ $case?->courtLabel() }}</p>
        <p class="text-sm truncate">{{ $case?->client?->name }} @if ($case?->partiesLabel())<span class="text-muted">· {{ $case->partiesLabel() }}</span>@endif</p>
        <div class="flex flex-wrap items-center gap-1.5 mt-1">
            @if ($hearing->purpose)<span class="badge-blue">{{ $hearing->purpose }}</span>@endif
            @if ($color === 'pending')<span class="badge-red">{{ __('Update pending') }}</span>@endif
            @if ($hearing->status === 'done')<span class="badge-green">{{ __('Done') }}</span>@endif
        </div>
        @if ($hearing->result)<p class="text-sm mt-1"><span class="text-muted">{{ __('Result') }}:</span> {{ \Illuminate\Support\Str::limit($hearing->result, 140) }}</p>@endif
    </div>
    <div class="flex flex-col gap-1.5 items-end shrink-0 no-print">
        @if ($canManage && $hearing->status === 'scheduled' && $hearing->hearing_date->lte(today()))
            <a href="{{ route('hearings.result', $hearing) }}" class="btn-primary btn-sm">{{ __('Update') }}</a>
        @elseif ($canManage && $hearing->status === 'scheduled')
            <a href="{{ route('hearings.result', $hearing) }}" class="btn-outline btn-sm">{{ __('Result') }}</a>
        @endif
        @if ($hearing->status === 'scheduled' && $case?->client && auth()->user()->hasPerm('messages.send'))
            <form method="POST" action="{{ route('hearings.remind', $hearing) }}" x-data>@csrf
                <button class="btn-ghost btn-sm text-xs" title="{{ __('Send reminder SMS now') }}"><x-icon name="send" class="size-4"/> {{ __('Remind') }}</button>
            </form>
        @endif
    </div>
</div>
