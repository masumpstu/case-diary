@extends('layouts.guest')
@section('content')
<div class="max-w-md mx-auto text-center px-4 py-20">
    <x-icon name="globe" class="size-14 mx-auto text-muted"/>
    <h1 class="page-title mt-3">{{ __('You are offline') }}</h1>
    <p class="text-muted mt-2">{{ __('Check your internet connection. Pages you opened recently are still available.') }}</p>
    <button onclick="location.reload()" class="btn-primary mt-5">{{ __('Try again') }}</button>
</div>
@endsection
