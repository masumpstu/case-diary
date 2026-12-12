@extends('layouts.app', ['title' => __('Import from Excel')])
@section('content')
<x-page-header :title="__('Import from Excel')" :subtitle="__('Bring your old diary into Case Diary in a few minutes')"/>
<div class="grid gap-4 md:grid-cols-2">
    @foreach (['clients' => __('Clients'), 'cases' => __('Cases with next hearing')] as $type => $label)
        <form method="POST" action="{{ route('import.run', $type) }}" enctype="multipart/form-data" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ $label }}</h2>
            <ol class="list-decimal space-y-1 ps-5 text-sm">
                <li><a class="link" href="{{ route('import.template', $type) }}">{{ __('Download the Excel template') }}</a></li>
                <li>{{ __('Fill one row per item. Keep the first row (column names) as it is.') }}</li>
                <li>{{ __('Upload the file here.') }}</li>
            </ol>
            <div class="flex flex-wrap gap-1">@foreach ($columns[$type] as $col)<code class="badge badge-gray">{{ $col }}</code>@endforeach</div>
            @if ($type === 'cases')<p class="hint">{{ __('Dates as YYYY-MM-DD or DD/MM/YYYY. Clients are matched by mobile number or created. Courts are matched by name.') }}</p>@endif
            <input type="file" name="file" accept=".xlsx" required class="input">
            <button class="btn-primary w-full"><x-icon name="upload" class="size-4"/> {{ __('Import') }}</button>
        </form>
    @endforeach
</div>
@endsection
