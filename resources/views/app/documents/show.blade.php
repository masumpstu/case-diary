@extends('layouts.app', ['title' => $document->title])
@section('content')
@php
    $u = auth()->user();
    $v = $document->versions->first();
    $manage = $u->hasPerm('documents.manage');
@endphp
<x-page-header :title="$document->title" :subtitle="$document->folder.($document->legalCase ? ' · '.$document->legalCase->case_no : '')" :back="$document->legalCase ? route('cases.show', [$document->legalCase, 'tab' => 'documents']) : route('documents.index')">
    <x-slot:actions>
        @if ($v)
            <a href="{{ $document->signedUrl($v, true) }}" class="btn-outline btn-sm"><x-icon name="download" class="size-4"/> {{ __('Download') }}</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <div class="card overflow-hidden">
            @if ($v && $v->isImage())
                <img src="{{ $document->signedUrl($v, false, 60) }}" alt="{{ $document->title }}" class="mx-auto max-h-[80vh]">
            @elseif ($v && $v->isPdf())
                <iframe src="{{ $document->signedUrl($v, false, 60) }}" class="h-[80vh] w-full" title="{{ $document->title }}"></iframe>
            @else
                <div class="p-8 text-center">
                    <x-icon name="file" class="mx-auto size-12 text-muted"/>
                    <p class="mt-2 text-muted">{{ __('Preview is not available for this file type.') }}</p>
                    @if ($v)<a href="{{ $document->signedUrl($v, true) }}" class="btn-primary mt-3">{{ __('Download') }}</a>@endif
                </div>
            @endif
        </div>

        <div class="card card-pad" x-data="{ open: false }">
            <div class="flex items-center justify-between">
                <h2 class="card-title">{{ __('Text in document (OCR)') }}</h2>
                <button type="button" class="btn-ghost btn-sm" @click="open = !open" x-text="open ? '{{ __('Hide') }}' : '{{ __('Show') }}'"></button>
            </div>
            <div x-show="open" x-collapse>
                @if ($manage)
                <form method="POST" action="{{ route('documents.update', $document) }}" class="mt-3 space-y-2">
                    @csrf @method('PUT')
                    <input type="hidden" name="title" value="{{ $document->title }}">
                    <input type="hidden" name="folder" value="{{ $document->folder }}">
                    <input type="hidden" name="tags" value="{{ implode(', ', $document->tags ?? []) }}">
                    <input type="hidden" name="legal_case_id" value="{{ $document->legal_case_id }}">
                    <input type="hidden" name="shared_with_client" value="{{ $document->shared_with_client ? 1 : 0 }}">
                    <textarea name="ocr_text" rows="10" class="input font-body">{{ $document->ocr_text }}</textarea>
                    <button class="btn-outline btn-sm">{{ __('Save text') }}</button>
                </form>
                @else
                    <pre class="mt-3 whitespace-pre-wrap font-body text-sm">{{ $document->ocr_text ?: __('No text read yet.') }}</pre>
                @endif
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="card-title">{{ __('Version history') }}</h2>
            <ul class="mt-2 divide-y divide-line">
                @foreach ($document->versions as $ver)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                        <div>
                            <span class="badge {{ $loop->first ? 'badge-green' : 'badge-gray' }}">v{{ num($ver->version) }}</span>
                            {{ $ver->original_name }} · {{ human_bytes($ver->size) }}
                            <div class="text-muted">{{ bdate($ver->created_at) }} · {{ $ver->creator?->name }} @if ($ver->note) · {{ $ver->note }} @endif</div>
                        </div>
                        <div class="flex gap-1">
                            <a class="btn-ghost btn-sm" href="{{ $document->signedUrl($ver) }}" target="_blank" rel="noopener"><x-icon name="eye" class="size-4"/></a>
                            <a class="btn-ghost btn-sm" href="{{ $document->signedUrl($ver, true) }}"><x-icon name="download" class="size-4"/></a>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($manage)
            <form method="POST" action="{{ route('documents.versions.store', $document) }}" enctype="multipart/form-data" class="mt-3 grid gap-2 sm:grid-cols-3">
                @csrf
                <input type="file" name="file" required class="input sm:col-span-2">
                <input name="note" class="input" placeholder="{{ __('What changed?') }}">
                <button class="btn-outline btn-sm sm:col-span-3"><x-icon name="upload" class="size-4"/> {{ __('Upload new version') }}</button>
            </form>
            @endif
        </div>
    </div>

    <div class="space-y-4">
        <div class="card card-pad text-sm space-y-1">
            <div><span class="text-muted">{{ __('Client') }}:</span> {{ $document->client?->name ?? '—' }}</div>
            <div><span class="text-muted">{{ __('Uploaded by') }}:</span> {{ $document->uploader?->name ?? '—' }}</div>
            <div><span class="text-muted">{{ __('Date') }}:</span> {{ bdate($document->created_at) }}</div>
            <div class="flex flex-wrap gap-1 pt-1">
                @foreach ($document->tags ?? [] as $tag)<a href="{{ route('documents.index', ['tag' => $tag]) }}" class="badge badge-gray">#{{ $tag }}</a>@endforeach
            </div>
        </div>
        @if ($manage)
        <form method="POST" action="{{ route('documents.update', $document) }}" class="card card-pad space-y-3">
            @csrf @method('PUT')
            <h2 class="card-title">{{ __('Details') }}</h2>
            <x-field name="title" :label="__('Title')" :value="$document->title" required/>
            <x-case-select :case="$document->legalCase"/>
            <div>
                <x-field name="folder" :label="__('Folder')" :value="$document->folder" list="doc-folders"/>
                <datalist id="doc-folders">@foreach ($folders as $f)<option value="{{ $f }}">@endforeach</datalist>
            </div>
            <x-field name="tags" :label="__('Tags')" :value="implode(', ', $document->tags ?? [])" :hint="__('Separate with commas')"/>
            <x-field name="shared_with_client" type="checkbox" :label="__('Share with client in portal')" :value="$document->shared_with_client"/>
            <button class="btn-primary w-full">{{ __('Save') }}</button>
        </form>
        <x-delete-button :action="route('documents.destroy', $document)" :label="__('Delete document')"/>
        @endif
    </div>
</div>
@endsection
