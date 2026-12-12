@extends('layouts.app', ['title' => $draft->title])
@section('content')
<x-page-header :title="$draft->title" :subtitle="$draft->legalCase?->case_no" :back="route('drafts.index')">
    <x-slot:actions>
        <a href="{{ route('drafts.print', $draft) }}" target="_blank" class="btn-outline btn-sm"><x-icon name="printer" class="size-4"/> {{ __('Print') }}</a>
        <a href="{{ route('drafts.pdf', $draft) }}" class="btn-outline btn-sm"><x-icon name="download" class="size-4"/> PDF</a>
    </x-slot:actions>
</x-page-header>
<form method="POST" action="{{ route('drafts.update', $draft) }}" class="space-y-3">
    @csrf @method('PUT')
    <input name="title" value="{{ old('title', $draft->title) }}" class="input" required>
    @include('app.drafts._editor', ['name' => 'body', 'value' => $draft->body])
    <div class="flex justify-between gap-2">
        <span></span>
        <button class="btn-primary"><x-icon name="check" class="size-4"/> {{ __('Save draft') }}</button>
    </div>
</form>
<div class="mt-3"><x-delete-button :action="route('drafts.destroy', $draft)" :label="__('Delete draft')"/></div>
@endsection
