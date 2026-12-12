<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-screen" x-data="appShell()" x-init="init()">
<div class="max-w-2xl mx-auto px-4 py-8">
    <div class="flex items-center gap-3 mb-6">
        <span class="grid place-items-center size-11 rounded-xl bg-primary text-white"><x-icon name="scale" class="size-6"/></span>
        <div><p class="font-heading text-xl font-bold">Case Diary</p><p class="text-sm text-muted">{{ __('Web installer') }}</p></div>
        <div class="flex-1"></div>
        <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="btn-ghost btn-sm">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</a>
    </div>
    @php $steps = [__('Requirements'), __('Database'), __('Install'), __('Admin account'), __('Done')]; $current = $step ?? 1; @endphp
    <ol class="flex gap-1 mb-6 text-xs">
        @foreach ($steps as $i => $s)
            <li class="flex-1"><div class="h-1.5 rounded-full {{ $i + 1 <= $current ? 'bg-primary' : 'bg-line' }}"></div><span class="block mt-1 {{ $i + 1 === $current ? 'text-primary font-bold' : 'text-muted' }}">{{ $s }}</span></li>
        @endforeach
    </ol>
    <div class="mb-3"><x-flash/></div>
    <div class="card card-pad md:p-7">@yield('content')</div>
</div>
</body>
</html>
