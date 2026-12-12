@extends('layouts.app', ['title' => $case->exists ? __('Edit case') : __('New case')])
@section('content')
<x-page-header :title="$case->exists ? __('Edit case') : __('New case')" :back="$case->exists ? route('cases.show', $case) : route('cases.index')"/>
<form method="POST" action="{{ $case->exists ? route('cases.update', $case) : route('cases.store') }}" class="grid gap-4 max-w-4xl">
    @csrf @if ($case->exists) @method('PUT') @endif
    <section class="card card-pad grid gap-4 md:grid-cols-2">
        <h2 class="card-title md:col-span-2">{{ __('Case details') }}</h2>
        <x-field name="case_no" :label="__('Case number')" :value="$case->case_no" required :placeholder="__('e.g. 123/2026')"/>
        <div>
            <x-field name="case_type" :label="__('Case type')" :value="$case->case_type" list="case-types"/>
            <datalist id="case-types">@foreach (\App\Models\LegalCase::TYPES as $t)<option value="{{ $t }}">@endforeach</datalist>
        </div>
        <x-field name="section_law" :label="__('Section / law')" :value="$case->section_law" :placeholder="__('e.g. 420/406 Penal Code')" class="md:col-span-2"/>
        <div class="md:col-span-2"><x-court-picker name="court_id" :value="$case->court_id" :label="__('Court')"/></div>
        <x-field name="filing_date" type="date" :label="__('Filing date')" :value="$case->filing_date"/>
        <x-field name="status" type="select" :label="__('Status')" :options="collect(\App\Models\LegalCase::STATUSES)->map(fn ($l) => __($l))->all()" :value="$case->status" required/>
    </section>
    <section class="card card-pad grid gap-4 md:grid-cols-2">
        <h2 class="card-title md:col-span-2">{{ __('Client and parties') }}</h2>
        <div class="md:col-span-2">
            <x-client-picker name="client_id" :value="$case->client_id" :label="__('Client')"/>
            @if (auth()->user()->hasPerm('clients.manage'))<a href="{{ route('clients.create') }}" target="_blank" class="link text-sm">+ {{ __('Add a new client') }}</a>@endif
        </div>
        <x-field name="client_side" type="select" :label="__('Client is the')" :options="collect(\App\Models\LegalCase::SIDES)->map(fn ($l) => __($l))->all()" :value="$case->client_side" :empty="__('Select')"/>
        <div></div>
        <x-field name="first_party" :label="__('First party (plaintiff / complainant)')" :value="$case->first_party"/>
        <x-field name="second_party" :label="__('Second party (defendant / accused)')" :value="$case->second_party"/>
        <x-field name="opposite_lawyer" :label="__('Opposite lawyer')" :value="$case->opposite_lawyer"/>
        <x-field name="opposite_lawyer_phone" :label="__('Opposite lawyer mobile')" :value="$case->opposite_lawyer_phone" inputmode="tel"/>
    </section>
    <section class="card card-pad grid gap-4 md:grid-cols-2">
        <h2 class="card-title md:col-span-2">{{ __('Fees, team and notes') }}</h2>
        <x-field name="agreed_fee" type="number" step="0.01" min="0" :label="__('Agreed fee (৳)')" :value="$case->agreed_fee"/>
        <x-field name="assigned_to" type="select" :label="__('Assigned to')" :options="$team->pluck('name', 'id')->all()" :value="$case->assigned_to" :empty="__('Nobody')"/>
        <x-field name="description" type="textarea" :label="__('Case summary')" :value="$case->description" class="md:col-span-2"/>
        <x-field name="notes" type="textarea" :label="__('Private notes')" :value="$case->notes" class="md:col-span-2"/>
    </section>
    @unless ($case->exists)
    <section class="card card-pad grid gap-4 md:grid-cols-2">
        <h2 class="card-title md:col-span-2">{{ __('First hearing') }} <span class="text-sm font-normal text-muted">({{ __('optional') }})</span></h2>
        <x-field name="first_hearing_date" type="date" :label="__('Hearing date')"/>
        <div><x-field name="first_hearing_purpose" :label="__('Purpose')" list="purposes"/><datalist id="purposes">@foreach (\App\Models\Hearing::PURPOSES as $p)<option value="{{ $p }}">@endforeach</datalist></div>
    </section>
    @endunless
    <div class="flex justify-end gap-2"><a href="{{ url()->previous() }}" class="btn-outline">{{ __('Cancel') }}</a><button class="btn-primary">{{ __('Save case') }}</button></div>
</form>
@endsection
