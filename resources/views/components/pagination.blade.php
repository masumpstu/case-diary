@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-2 mt-4 no-print" role="navigation">
    @if ($paginator->onFirstPage())
        <span class="btn-outline btn-sm opacity-40"><x-icon name="chevron-left" class="size-4"/> {{ __('Previous') }}</span>
    @else
        <a class="btn-outline btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" class="size-4"/> {{ __('Previous') }}</a>
    @endif
    <span class="text-sm text-muted">{{ num($paginator->currentPage()) }} / {{ num($paginator->lastPage()) }}</span>
    @if ($paginator->hasMorePages())
        <a class="btn-outline btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }} <x-icon name="chevron-right" class="size-4"/></a>
    @else
        <span class="btn-outline btn-sm opacity-40">{{ __('Next') }} <x-icon name="chevron-right" class="size-4"/></span>
    @endif
</nav>
@endif
