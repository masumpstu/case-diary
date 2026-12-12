@extends('layouts.install', ['step' => 3])
@section('content')
<h2 class="card-title mb-1">{{ __('Install database tables') }}</h2>
@if (! $connected)
    <p class="text-red-700 text-sm">{{ __('Could not connect to the database. Go back and check the details.') }}</p>
    <a href="{{ route('install.database') }}" class="btn-outline mt-4">{{ __('Back') }}</a>
@else
    <p class="text-muted text-sm mb-4">{{ __('The installer will create all tables and load the Bangladesh court list, public holidays and draft templates.') }}</p>
    @error('migrate')<pre class="text-xs bg-red-50 text-red-800 p-3 rounded-lg whitespace-pre-wrap mb-3">{{ $message }}</pre>@enderror
    <form method="POST" action="{{ route('install.migrate.run') }}" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-field type="checkbox" name="demo" :label="__('Also add demo data (one chamber with sample clients, cases and hearings)')" :value="true"/>
        <div class="mt-6 flex justify-end">
            <button class="btn-primary" :disabled="busy"><span x-show="!busy">{{ __('Install now') }}</span><span x-show="busy" x-cloak>{{ __('Installing… please wait') }}</span></button>
        </div>
    </form>
@endif
@endsection
