@extends('layouts.app', ['title' => __('Documents')])
@section('content')
@php
    $u = auth()->user();
    $limit = $chamber->storageLimitBytes();
    $pct = $limit ? min(100, round($chamber->storage_used / $limit * 100)) : 0;
@endphp
<x-page-header :title="__('Documents')" :subtitle="$case ? $case->case_no : __('Scanned papers, orders and files')" :back="$case ? route('cases.show', [$case, 'tab' => 'documents']) : null">
    <x-slot:actions>
        @if ($u->hasPerm('documents.manage'))
            <a href="{{ route('documents.scan', array_filter(['case_id' => $case?->id])) }}" class="btn-primary btn-sm"><x-icon name="camera" class="size-4"/> {{ __('Scan') }}</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <form method="GET" class="card card-pad grid gap-3 sm:grid-cols-3">
            @if ($case)<input type="hidden" name="case_id" value="{{ $case->id }}">@endif
            <div class="sm:col-span-2"><input type="search" name="q" value="{{ $q }}" class="input" placeholder="{{ __('Search title, text inside scans, tag or case no…') }}"></div>
            <select name="folder" class="input" onchange="this.form.submit()">
                <option value="">{{ __('All folders') }}</option>
                @foreach ($folders as $f)<option value="{{ $f }}" @selected(request('folder') === $f)>{{ $f }}</option>@endforeach
            </select>
        </form>
        @if (request('tag'))<p class="text-sm">{{ __('Tag') }}: <span class="badge badge-gray">#{{ request('tag') }}</span> <a class="link" href="{{ request()->fullUrlWithQuery(['tag' => null]) }}">{{ __('Clear') }}</a></p>@endif
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($documents as $document)
                @include('app.documents.card')
            @empty
                <div class="card sm:col-span-2"><x-empty icon="folder" :text="__('No documents yet. Scan a paper with your phone camera or upload a file.')"/></div>
            @endforelse
        </div>
        {{ $documents->links() }}
    </div>

    <div class="space-y-4">
        <div class="card card-pad">
            <h2 class="card-title">{{ __('Storage') }}</h2>
            <div class="mt-2 text-sm">{{ human_bytes($chamber->storage_used) }} @if ($limit) / {{ human_bytes($limit) }} @else · {{ __('Unlimited') }} @endif</div>
            @if ($limit)
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-2"><div class="h-full rounded-full {{ $pct > 90 ? 'bg-red-500' : 'bg-primary' }}" style="width: {{ $pct }}%"></div></div>
            @endif
        </div>
        @if ($u->hasPerm('documents.manage'))
        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Upload files') }}</h2>
            <div>
                <label class="label">{{ __('Files') }} <span class="text-red-600">*</span></label>
                <input type="file" name="files[]" multiple required class="input" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.txt">
                <p class="hint">{{ __('PDF, images, Word, Excel. Max 25 MB each.') }}</p>
                @error('files')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                @error('files.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <x-field name="title" :label="__('Title')" :placeholder="__('Leave blank to use file name')"/>
            <x-case-select :case="$case"/>
            <div>
                <x-field name="folder" :label="__('Folder')" :value="request('folder', 'General')" list="doc-folders"/>
                <datalist id="doc-folders">@foreach ($folders->merge(['General', 'Orders', 'Petitions', 'Evidence', 'Deeds', 'Certified copies'])->unique() as $f)<option value="{{ $f }}">@endforeach</datalist>
            </div>
            <x-field name="tags" :label="__('Tags')" :hint="__('Separate with commas')"/>
            <x-field name="shared_with_client" type="checkbox" :label="__('Share with client in portal')"/>
            <button class="btn-primary w-full"><x-icon name="upload" class="size-4"/> {{ __('Upload') }}</button>
        </form>
        @endif
    </div>
</div>
@endsection
