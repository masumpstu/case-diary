@extends('layouts.install', ['step' => 1])
@section('content')
<h2 class="card-title mb-1">{{ __('Welcome to Case Diary') }}</h2>
<p class="text-muted text-sm mb-4">{{ __('This installer will set up the database, create the super admin account and finish the setup. It takes about two minutes.') }}</p>
<ul class="divide-y divide-line text-sm">
    @foreach ($checks as $label => $pass)
        <li class="flex items-center justify-between py-2"><span>{{ $label }}</span>
            @if ($pass)<span class="badge-green"><x-icon name="check" class="size-3.5"/> OK</span>@else<span class="badge-red"><x-icon name="x" class="size-3.5"/> {{ __('Missing') }}</span>@endif
        </li>
    @endforeach
</ul>
@if (! $ok)
    <p class="mt-4 text-sm text-red-700">{{ __('Please fix the items marked Missing (from cPanel → Select PHP Version / File Manager permissions), then reload this page.') }}</p>
@endif
<div class="mt-6 flex justify-end">
    <a href="{{ route('install.database') }}" class="btn-primary {{ $ok ? '' : 'opacity-50 pointer-events-none' }}">{{ __('Next') }} <x-icon name="chevron-right" class="size-4"/></a>
</div>
@endsection
