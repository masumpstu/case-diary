@extends('layouts.app', ['title' => __('Scan document')])
@section('content')
<x-page-header :title="__('Scan document')" :subtitle="__('Take photos of each page, crop, enhance and save as one PDF')" :back="$case ? route('cases.show', [$case, 'tab' => 'documents']) : route('documents.index')"/>

<div x-data="scanner({ uploadUrl: '{{ route('documents.store') }}', caseId: {{ $case?->id ?? 'null' }} })" x-init="init()" class="space-y-4">

    {{-- Step 1: capture --}}
    <section x-show="step === 'capture'" class="space-y-4">
        <div class="card overflow-hidden">
            <div class="relative aspect-[3/4] max-h-[70vh] w-full bg-black sm:aspect-video">
                <video x-ref="video" playsinline muted autoplay class="size-full object-contain" x-show="streaming"></video>
                <div x-show="!streaming" class="absolute inset-0 grid place-items-center p-6 text-center text-white/80">
                    <div class="space-y-3">
                        <x-icon name="camera" class="mx-auto size-12"/>
                        <p x-text="cameraError || '{{ __('Point the camera at the page. Good light and a dark background give the best crop.') }}'"></p>
                        <button type="button" class="btn-primary" @click="startCamera()">{{ __('Open camera') }}</button>
                    </div>
                </div>
                <div x-show="streaming" class="pointer-events-none absolute inset-6 rounded-xl border-2 border-dashed border-white/60"></div>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3 p-3">
                <label class="btn-outline cursor-pointer">
                    <x-icon name="upload" class="size-4"/> {{ __('Choose photos') }}
                    <input type="file" accept="image/*" capture="environment" multiple class="hidden" @change="fromFiles($event)">
                </label>
                <button type="button" class="grid size-16 place-items-center rounded-full bg-primary text-white shadow-lg disabled:opacity-40" :disabled="!streaming || busy" @click="snap()" aria-label="{{ __('Capture page') }}">
                    <x-icon name="camera" class="size-7"/>
                </button>
                <button type="button" class="btn-primary" x-show="pages.length" x-cloak @click="stopCamera(); step = 'review'">
                    {{ __('Done') }} (<span x-text="cdNum(pages.length)"></span>)
                </button>
            </div>
        </div>
        <p class="hint text-center" x-show="busy" x-cloak x-text="message"></p>
    </section>

    {{-- Step 2: crop & enhance one page --}}
    <section x-show="step === 'edit'" x-cloak class="space-y-3">
        <div class="card p-2">
            <div class="relative mx-auto w-fit touch-none select-none" x-ref="cropBox">
                <img x-ref="cropImg" :src="editing ? editing.original : ''" class="block max-h-[65vh] max-w-full" @load="layoutCrop()" alt="">
                <svg class="absolute inset-0 size-full" x-show="cropReady">
                    <polygon :points="polyPoints()" fill="rgba(37,99,235,.15)" stroke="var(--c-primary)" stroke-width="2"/>
                    <template x-for="(p, i) in corners" :key="i">
                        <circle :cx="p.x * scale" :cy="p.y * scale" r="14" fill="white" stroke="var(--c-primary)" stroke-width="3" class="cursor-move" @pointerdown.prevent="dragStart(i, $event)"/>
                    </template>
                </svg>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2">
            <button type="button" class="btn-outline btn-sm" @click="autoDetect()"><x-icon name="wand" class="size-4"/> {{ __('Auto detect edges') }}</button>
            <button type="button" class="btn-outline btn-sm" @click="resetCorners()">{{ __('Full page') }}</button>
            <button type="button" class="btn-outline btn-sm" @click="rotateEditing()"><x-icon name="rotate" class="size-4"/> {{ __('Rotate') }}</button>
        </div>
        <div class="flex flex-wrap justify-center gap-2">
            @foreach (['original' => __('Original'), 'magic' => __('Magic colour'), 'gray' => __('Grayscale'), 'bw' => __('Black & white')] as $key => $label)
                <button type="button" class="chip" :class="filter === '{{ $key }}' && 'chip-active'" @click="filter = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex justify-center gap-2">
            <button type="button" class="btn-ghost" @click="cancelEdit()">{{ __('Cancel') }}</button>
            <button type="button" class="btn-primary" :disabled="busy" @click="applyEdit()">{{ __('Apply') }}</button>
        </div>
        <p class="hint text-center" x-show="busy" x-text="message"></p>
    </section>

    {{-- Step 3: review, reorder, save --}}
    <section x-show="step === 'review'" x-cloak class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="card-title">{{ __('Pages') }} (<span x-text="cdNum(pages.length)"></span>)</h2>
                <button type="button" class="btn-outline btn-sm" @click="step = 'capture'; startCamera()"><x-icon name="plus" class="size-4"/> {{ __('Add page') }}</button>
            </div>
            <p class="hint">{{ __('Drag pages to change their order. Tap a page to crop or enhance it again.') }}</p>
            <div x-ref="pageList" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <template x-for="(page, i) in pages" :key="page.id">
                    <div class="card relative overflow-hidden p-1" :data-id="page.id">
                        <img :src="page.processed" class="aspect-[3/4] w-full cursor-pointer rounded-lg object-cover" @click="editPage(i)" alt="">
                        <span class="badge badge-gray absolute start-2 top-2" x-text="cdNum(i + 1)"></span>
                        <button type="button" class="absolute end-2 top-2 grid size-7 place-items-center rounded-full bg-red-600 text-white" @click="removePage(i)" aria-label="{{ __('Remove') }}">&times;</button>
                    </div>
                </template>
            </div>
            <div class="card" x-show="!pages.length"><x-empty icon="camera" :text="__('No pages yet.')"/></div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="card-title">{{ __('Save as PDF') }}</h2>
            <div><label class="label">{{ __('Title') }}</label><input class="input" x-model="title" placeholder="{{ __('e.g. Order sheet 12/12') }}"></div>
            <x-case-select :case="$case" name="scan_case_id"/>
            <div>
                <label class="label">{{ __('Folder') }}</label>
                <input class="input" x-model="folder" list="scan-folders">
                <datalist id="scan-folders">@foreach ($folders->merge(['General', 'Orders', 'Petitions', 'Evidence', 'Deeds', 'Certified copies'])->unique() as $f)<option value="{{ $f }}">@endforeach</datalist>
            </div>
            <div><label class="label">{{ __('Tags') }}</label><input class="input" x-model="tags" placeholder="{{ __('Separate with commas') }}"></div>
            <label class="flex items-center gap-2"><input type="checkbox" class="checkbox" x-model="shared"> {{ __('Share with client in portal') }}</label>
            <label class="flex items-center gap-2"><input type="checkbox" class="checkbox" x-model="ocr"> {{ __('Read text (OCR, Bangla + English)') }}</label>
            <p class="hint" x-show="ocr">{{ __('Text reading runs on this phone and can take a minute for many pages. The text becomes searchable.') }}</p>
            <div x-show="busy" x-cloak>
                <div class="h-2 overflow-hidden rounded-full bg-surface-2"><div class="h-full bg-primary transition-all" :style="`width:${progress}%`"></div></div>
                <p class="hint mt-1" x-text="message"></p>
            </div>
            <p class="text-sm text-red-600" x-show="error" x-text="error"></p>
            <button type="button" class="btn-primary w-full" :disabled="busy || !pages.length" @click="save()"><x-icon name="check" class="size-4"/> {{ __('Save document') }}</button>
        </div>
    </section>

    <canvas x-ref="work" class="hidden"></canvas>
</div>
@endsection
