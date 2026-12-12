@extends('layouts.app', ['title' => __('Drafts')])
@section('content')
<x-page-header :title="__('Drafts')" :subtitle="__('Okalatnama, hazira, time petition and more, filled from your case')">
    <x-slot:actions>
        <a href="{{ route('draft-templates.index') }}" class="btn-outline btn-sm"><x-icon name="list" class="size-4"/> {{ __('Templates') }}</a>
        <a href="{{ route('drafts.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('New draft') }}</a>
    </x-slot:actions>
</x-page-header>
<div class="mb-4 flex flex-wrap gap-2">
    @foreach ($templates->take(8) as $t)
        <a href="{{ route('drafts.create', ['template' => $t->id]) }}" class="chip">{{ $t->name }}</a>
    @endforeach
</div>
<div class="card">
    <ul class="divide-y divide-line">
        @forelse ($drafts as $draft)
            <li class="flex items-center gap-3 px-4 py-3">
                <x-icon name="file" class="size-5 shrink-0 text-primary"/>
                <a href="{{ route('drafts.edit', $draft) }}" class="min-w-0 flex-1">
                    <div class="truncate font-semibold">{{ $draft->title }}</div>
                    <div class="text-sm text-muted">{{ $draft->template?->name }} · {{ bdate($draft->updated_at) }}</div>
                </a>
                <a href="{{ route('drafts.print', $draft) }}" target="_blank" class="btn-ghost btn-sm" aria-label="{{ __('Print') }}"><x-icon name="printer" class="size-4"/></a>
                <a href="{{ route('drafts.pdf', $draft) }}" class="btn-ghost btn-sm" aria-label="PDF"><x-icon name="download" class="size-4"/></a>
            </li>
        @empty
            <li><x-empty icon="file" :text="__('No drafts yet. Pick a template and a case, and the draft fills itself.')"/></li>
        @endforelse
    </ul>
</div>
{{ $drafts->links() }}
@endsection
