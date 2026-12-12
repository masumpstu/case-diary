@extends('layouts.app', ['title' => $template->exists ? __('Edit template') : __('New template')])
@section('content')
<x-page-header :title="$template->exists ? __('Edit template') : __('New template')" :back="route('draft-templates.index')"/>
<form method="POST" action="{{ $template->exists ? route('draft-templates.update', $template) : route('draft-templates.store') }}" class="grid gap-4 lg:grid-cols-4">
    @csrf
    @if ($template->exists) @method('PUT') @endif
    <div class="space-y-3 lg:col-span-3">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="name" :label="__('Template name')" :value="$template->name" required/>
            <x-field name="category" type="select" :label="__('Type')" :value="$template->category" :options="['okalatnama' => __('Okalatnama'), 'hazira' => __('Hazira'), 'petition' => __('Petition'), 'application' => __('Application'), 'notice' => __('Notice'), 'affidavit' => __('Affidavit'), 'other' => __('Other')]"/>
        </div>
        @include('app.drafts._editor', ['name' => 'body', 'value' => old('body', $template->body)])
        @error('body')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <button class="btn-primary">{{ __('Save template') }}</button>
    </div>
    <div class="card card-pad h-fit space-y-2 lg:sticky lg:top-20">
        <h2 class="card-title">{{ __('Fill-in words') }}</h2>
        <p class="hint">{{ __('Tap to insert. They are replaced with case details when you make a draft.') }}</p>
        <div class="flex flex-wrap gap-1">
            @foreach ($placeholders as $ph => $desc)
                <button type="button" class="badge badge-blue" title="{{ __($desc) }}" onclick="document.execCommand('insertText', false, @js($ph))">{{ $ph }}</button>
            @endforeach
        </div>
    </div>
</form>
@endsection
