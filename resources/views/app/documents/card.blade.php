@php $v = $document->latestVersion; @endphp
<a href="{{ route('documents.show', $document) }}" class="card flex gap-3 p-3 transition hover:shadow-md">
    <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-surface-2 text-primary">
        @if ($v && $v->isImage())
            <img src="{{ $document->signedUrl($v, false, 60) }}" alt="" class="size-full object-cover" loading="lazy">
        @elseif ($v && $v->isPdf())
            <x-icon name="file" class="size-8"/><span class="sr-only">PDF</span>
        @else
            <x-icon name="folder" class="size-8"/>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <div class="truncate font-semibold">{{ $document->title }}</div>
        <div class="mt-0.5 truncate text-sm text-muted">
            {{ $document->folder }}@if ($document->legalCase) · {{ $document->legalCase->case_no }}@endif
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-1 text-xs">
            @if ($document->current_version > 1)<span class="badge badge-blue">v{{ num($document->current_version) }}</span>@endif
            @if ($document->shared_with_client)<span class="badge badge-green">{{ __('Shared') }}</span>@endif
            @if ($document->ocr_text)<span class="badge badge-purple">OCR</span>@endif
            @foreach (array_slice($document->tags ?? [], 0, 3) as $tag)<span class="badge badge-gray">#{{ $tag }}</span>@endforeach
            <span class="text-muted">{{ $v ? human_bytes($v->size) : '' }} · {{ bdate($document->created_at) }}</span>
        </div>
    </div>
</a>
