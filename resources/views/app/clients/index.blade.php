@extends('layouts.app', ['title' => __('Clients')])
@section('content')
<x-page-header :title="__('Clients')" :subtitle="__(':n clients', ['n' => num($clients->total())])">
    <x-slot:actions>
        @if (auth()->user()->hasPerm('clients.manage'))
            <a href="{{ route('import.index') }}" class="btn-outline btn-sm"><x-icon name="upload" class="size-4"/> {{ __('Import') }}</a>
            <a href="{{ route('clients.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4"/> {{ __('New client') }}</a>
        @endif
    </x-slot:actions>
</x-page-header>
<form class="mb-4 relative"><x-icon name="search" class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted"/><input name="q" value="{{ $q }}" class="input pl-9" placeholder="{{ __('Search by name, mobile, NID or address') }}"></form>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
    @forelse ($clients as $client)
        <a href="{{ route('clients.show', $client) }}" class="card card-pad flex items-center gap-3 hover:-translate-y-0.5 transition">
            @if ($client->photo)<img src="{{ public_upload_url($client->photo) }}" class="size-12 rounded-full object-cover" alt="">@else<span class="grid place-items-center size-12 rounded-full bg-secondary/15 text-secondary font-bold text-lg shrink-0">{{ mb_substr($client->name, 0, 1) }}</span>@endif
            <span class="min-w-0 flex-1">
                <span class="block font-semibold truncate">{{ $client->name }}</span>
                <span class="block text-sm text-muted">{{ num($client->mobile) }}</span>
                <span class="block text-xs text-muted truncate">{{ $client->address }}</span>
            </span>
            <span class="badge-blue shrink-0">{{ __(':n cases', ['n' => num($client->cases_count)]) }}</span>
        </a>
    @empty
        <div class="card sm:col-span-2 lg:col-span-3"><x-empty icon="users" :text="__('No clients found.')"/></div>
    @endforelse
</div>
{{ $clients->links() }}
@endsection
