@extends('layouts.app', ['title' => __('Notifications')])
@section('content')
<x-page-header :title="__('Notifications')">
    <x-slot:actions>
        <button type="button" class="btn-outline btn-sm" x-data @click="$dispatch('enable-push')"><x-icon name="bell" class="size-4"/> {{ __('Turn on phone notifications') }}</button>
    </x-slot:actions>
</x-page-header>
<div class="card">
    <ul class="divide-y divide-line">
        @forelse ($notifications as $n)
            <li class="flex gap-3 px-4 py-3 {{ $n->read_at ? '' : 'bg-primary-soft/40' }}">
                <x-icon name="bell" class="mt-1 size-5 shrink-0 text-primary"/>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold">@if (! empty($n->data['url']))<a class="link" href="{{ $n->data['url'] }}">{{ $n->data['title'] ?? '' }}</a>@else{{ $n->data['title'] ?? '' }}@endif</div>
                    @if (! empty($n->data['body']))<div class="text-sm whitespace-pre-line">{{ $n->data['body'] }}</div>@endif
                    <div class="text-xs text-muted">{{ $n->created_at->diffForHumans() }}</div>
                </div>
            </li>
        @empty
            <li><x-empty icon="bell" :text="__('No notifications yet.')"/></li>
        @endforelse
    </ul>
</div>
{{ $notifications->links() }}
@endsection
