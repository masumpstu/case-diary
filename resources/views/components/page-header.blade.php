@props(['title', 'subtitle' => null, 'back' => null])
<div class="flex items-start gap-3 mb-4 flex-wrap">
    @if ($back)
        <a href="{{ $back }}" class="btn-ghost btn-sm -ml-2 mt-0.5" aria-label="{{ __('Back') }}"><x-icon name="arrow-left"/></a>
    @endif
    <div class="flex-1 min-w-0">
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)<p class="text-sm text-muted mt-0.5">{{ $subtitle }}</p>@endif
    </div>
    @if (isset($actions))<div class="flex gap-2 flex-wrap items-center no-print">{{ $actions }}</div>@endif
</div>
