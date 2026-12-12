@extends('layouts.app', ['title' => __('Reports')])
@section('content')
@php $canAccounts = auth()->user()->hasPerm('accounts.view'); @endphp
<x-page-header :title="__('Reports')" :subtitle="__('View, print or download as PDF and Excel')"/>
<div class="grid gap-4 md:grid-cols-2">
    @php
        $reports = [
            ['reports.cause-list', 'list', __('Cause list'), __('All hearings of a day, court by court'), [['date', 'date', __('Date'), today()->addDay()->toDateString()]]],
            ['reports.by-court', 'building', __('Hearings by court'), __('Hearings between two dates, grouped by court'), [['from', 'date', __('From'), today()->startOfMonth()->toDateString()], ['to', 'date', __('To'), today()->endOfMonth()->toDateString()]]],
            ['reports.by-status', 'briefcase', __('Cases by status'), __('Running, won, lost, disposed and order cases'), [['status', 'status', __('Status'), '']]],
            ['reports.clients', 'users', __('Client-wise report'), __('Cases, fees, paid and due for every client'), []],
        ];
        if ($canAccounts) {
            $reports[] = ['reports.income', 'money', __('Income report'), __('Fees received and expenses'), [['from', 'date', __('From'), today()->startOfMonth()->toDateString()], ['to', 'date', __('To'), today()->toDateString()]]];
        }
    @endphp
    @foreach ($reports as [$route, $icon, $title, $desc, $fields])
        <form method="GET" action="{{ route($route) }}" target="_blank" class="card card-pad space-y-3">
            <div class="flex items-start gap-3">
                <div class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary"><x-icon :name="$icon" class="size-5"/></div>
                <div><h2 class="card-title">{{ $title }}</h2><p class="text-sm text-muted">{{ $desc }}</p></div>
            </div>
            @if ($fields)
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($fields as [$fname, $ftype, $flabel, $fvalue])
                    <div>
                        <label class="label">{{ $flabel }}</label>
                        @if ($ftype === 'status')
                            <select name="status" class="input"><option value="">{{ __('All') }}</option>@foreach (\App\Models\LegalCase::STATUSES as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select>
                        @else
                            <input type="{{ $ftype }}" name="{{ $fname }}" value="{{ $fvalue }}" class="input">
                        @endif
                    </div>
                @endforeach
            </div>
            @endif
            <div class="flex flex-wrap gap-2">
                <button class="btn-primary btn-sm"><x-icon name="eye" class="size-4"/> {{ __('View') }}</button>
                <button name="format" value="print" class="btn-outline btn-sm"><x-icon name="printer" class="size-4"/> {{ __('Print') }}</button>
                <button name="format" value="pdf" class="btn-outline btn-sm">PDF</button>
                <button name="format" value="xlsx" class="btn-outline btn-sm">Excel</button>
            </div>
        </form>
    @endforeach
    @if (auth()->user()->hasPerm('backup.download'))
        <div class="card card-pad space-y-3">
            <div class="flex items-start gap-3">
                <div class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary"><x-icon name="database" class="size-5"/></div>
                <div><h2 class="card-title">{{ __('Backup') }}</h2><p class="text-sm text-muted">{{ __('Download all your chamber data as Excel') }}</p></div>
            </div>
            <a href="{{ route('backup.download') }}" class="btn-outline btn-sm w-fit"><x-icon name="download" class="size-4"/> {{ __('Download backup') }}</a>
        </div>
    @endif
</div>
@endsection
