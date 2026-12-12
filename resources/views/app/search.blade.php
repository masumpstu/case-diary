@extends('layouts.app', ['title' => __('Search')])
@section('content')
<form class="mb-4"><div class="relative"><x-icon name="search" class="size-5 absolute left-3 top-1/2 -translate-y-1/2 text-muted"/><input name="q" value="{{ $q }}" class="input pl-10" placeholder="{{ __('Search clients, cases, mobile…') }}" autofocus></div></form>
@if (mb_strlen($q) >= 2)
<div class="grid md:grid-cols-2 gap-4">
    <section class="card card-pad"><h2 class="card-title mb-2">{{ __('Cases') }}</h2>
        @forelse ($cases as $c)<a href="{{ route('cases.show', $c) }}" class="block py-2 border-b border-line last:border-0 hover:text-primary"><span class="font-semibold">{{ $c->case_no }}</span> <span class="text-sm text-muted">· {{ $c->client?->name }} · {{ $c->courtLabel() }}</span></a>
        @empty<p class="text-muted text-sm">{{ __('No cases found.') }}</p>@endforelse
    </section>
    <section class="card card-pad"><h2 class="card-title mb-2">{{ __('Clients') }}</h2>
        @forelse ($clients as $c)<a href="{{ route('clients.show', $c) }}" class="block py-2 border-b border-line last:border-0 hover:text-primary"><span class="font-semibold">{{ $c->name }}</span> <span class="text-sm text-muted">· {{ num($c->mobile) }}</span></a>
        @empty<p class="text-muted text-sm">{{ __('No clients found.') }}</p>@endforelse
    </section>
</div>
@else
<p class="text-muted text-sm">{{ __('Type at least 2 letters.') }}</p>
@endif
@endsection
