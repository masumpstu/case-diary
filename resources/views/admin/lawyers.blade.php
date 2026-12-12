@extends('layouts.admin', ['title' => __('Lawyers directory')])
@section('content')
<x-page-header :title="__('Lawyers directory')" :subtitle="__('Shared with every chamber')"/>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <form method="GET"><input type="search" name="q" value="{{ $q }}" class="input" placeholder="{{ __('Search name, mobile or bar…') }}"></form>
        <div class="card">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Bar association') }}</th><th>{{ __('Mobile') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($lawyers as $l)
                        <tr><td class="font-semibold">{{ $l->name }}<div class="text-xs text-muted">{{ $l->practice_court }}</div></td><td>{{ $l->bar_association }}</td><td>{{ num($l->mobile) }}</td><td class="text-end"><x-delete-button :action="route('admin.lawyers.destroy', $l)"/></td></tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="users" :text="__('No lawyers found.')"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        {{ $lawyers->links() }}
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.lawyers.store') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Add lawyer') }}</h2>
            <x-field name="name" :label="__('Name')" required/>
            <x-field name="mobile" :label="__('Mobile')"/>
            <x-field name="bar_association" :label="__('Bar association')"/>
            <x-field name="practice_court" :label="__('Practice court')"/>
            <x-field name="enrollment_no" :label="__('Enrolment no')"/>
            <x-field name="email" type="email" :label="__('Email')"/>
            <button class="btn-primary w-full">{{ __('Save') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.lawyers.import') }}" enctype="multipart/form-data" class="card card-pad space-y-3">
            @csrf
            <h2 class="card-title">{{ __('Import from Excel') }}</h2>
            <p class="hint">{{ __('Columns: name, bar_association, mobile, email, enrollment_no, practice_court, address') }}</p>
            <input type="file" name="file" accept=".xlsx" required class="input">
            <button class="btn-outline w-full">{{ __('Import') }}</button>
        </form>
    </div>
</div>
@endsection
