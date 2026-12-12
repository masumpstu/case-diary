@extends('layouts.guest')
@section('content')
<div class="max-w-md mx-auto px-4 py-8 md:py-14">
    <div class="card card-pad md:p-8">
        <h1 class="page-title text-center mb-1">@yield('heading')</h1>
        @hasSection('subheading')<p class="text-center text-muted text-sm mb-5">@yield('subheading')</p>@else<div class="mb-5"></div>@endif
        <div class="mb-3"><x-flash/></div>
        @yield('form')
    </div>
    @yield('below')
</div>
@endsection
