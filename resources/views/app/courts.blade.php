@extends('layouts.app', ['title' => __('Courts')])
@section('content')
@php $canManage = auth()->user()->hasPerm('cases.manage'); @endphp
<x-page-header :title="__('Courts')" :subtitle="__('All Bangladesh courts are built in. Add any court that is missing.')"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <div class="card card-pad">
            <h2 class="card-title">{{ __('Find a court') }}</h2>
            <div class="mt-2"><x-court-picker name="court_lookup"/></div>
        </div>
        <div class="card">
            <div class="card-pad pb-0"><h2 class="card-title">{{ __('Your custom courts') }}</h2></div>
            <ul class="divide-y divide-line">
                @forelse ($courts as $court)
                    <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                        <div><div class="font-semibold">{{ $court->name_bn }}</div><div class="text-sm text-muted">{{ collect([$court->name_en, $court->district])->filter()->join(' · ') }}</div></div>
                        @if ($canManage)<x-delete-button :action="route('courts.destroy', $court)"/>@endif
                    </li>
                @empty
                    <li><x-empty icon="building" :text="__('No custom courts yet.')"/></li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="space-y-4">
        @if ($canManage)
        <form method="POST" action="{{ route('courts.store') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Add custom court') }}</h2>
            <x-field name="name_bn" :label="__('Court name (Bangla)')" required/>
            <x-field name="name_en" :label="__('Court name (English)')"/>
            <x-field name="district" :label="__('District')"/>
            <button class="btn-primary w-full">{{ __('Add court') }}</button>
        </form>
        @endif
        <div class="card card-pad">
            <h2 class="card-title">{{ __('Most used') }}</h2>
            <ol class="mt-2 space-y-1 text-sm">
                @forelse ($usage as $u)
                    <li class="flex justify-between gap-2"><span>{{ $u->court?->label() }}</span><span class="badge badge-gray">{{ num($u->uses) }}</span></li>
                @empty
                    <li class="text-muted">{{ __('Courts you use most will show here and appear first in search.') }}</li>
                @endforelse
            </ol>
        </div>
    </div>
</div>
@endsection
