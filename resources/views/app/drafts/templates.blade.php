@extends('layouts.app', ['title' => __('Draft templates')])
@section('content')
<x-page-header :title="__('Draft templates')" :back="route('drafts.index')">
    <x-slot:actions><a href="{{ route('draft-templates.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('New template') }}</a></x-slot:actions>
</x-page-header>
<div class="card">
    <ul class="divide-y divide-line">
        @foreach ($templates as $t)
            <li class="flex flex-wrap items-center gap-2 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <div class="font-semibold">{{ $t->name }}</div>
                    <div class="text-sm text-muted">{{ __(ucfirst($t->category)) }} · @if ($t->chamber_id){{ __('Your template') }}@else{{ __('Built-in') }}@endif</div>
                </div>
                <a href="{{ route('drafts.create', ['template' => $t->id]) }}" class="btn-outline btn-sm">{{ __('Use') }}</a>
                @if ($t->chamber_id)
                    <a href="{{ route('draft-templates.edit', $t) }}" class="btn-ghost btn-sm" aria-label="{{ __('Edit') }}"><x-icon name="edit" class="size-4"/></a>
                    <x-delete-button :action="route('draft-templates.destroy', $t)"/>
                @else
                    <a href="{{ route('draft-templates.create', ['copy' => $t->id]) }}" class="btn-ghost btn-sm"><x-icon name="copy" class="size-4"/> {{ __('Copy') }}</a>
                @endif
            </li>
        @endforeach
    </ul>
</div>
@endsection
