@props(['label', 'value', 'icon' => 'info', 'href' => null, 'tone' => 'primary', 'key' => null])
@php
    $tones = ['primary' => 'bg-primary/10 text-primary', 'secondary' => 'bg-secondary/10 text-secondary', 'green' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400', 'red' => 'bg-red-500/10 text-red-700 dark:text-red-400', 'amber' => 'bg-amber-500/10 text-amber-700 dark:text-amber-400', 'blue' => 'bg-sky-500/10 text-sky-700 dark:text-sky-400', 'purple' => 'bg-violet-500/10 text-violet-700 dark:text-violet-400'];
@endphp
<a @if ($href) href="{{ $href }}" @endif class="card card-pad flex items-center gap-3 hover:-translate-y-0.5 hover:shadow-md transition">
    <span class="grid place-items-center size-11 rounded-xl {{ $tones[$tone] ?? $tones['primary'] }} shrink-0"><x-icon :name="$icon" class="size-6"/></span>
    <span class="min-w-0">
        <span class="block stat-num leading-tight" @if ($key) data-stat="{{ $key }}" @endif>{{ $value }}</span>
        <span class="block text-sm text-muted truncate">{{ $label }}</span>
    </span>
</a>
