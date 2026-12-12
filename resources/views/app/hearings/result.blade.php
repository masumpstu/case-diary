@extends('layouts.app', ['title' => __('Hearing result')])
@section('content')
@php $case = $hearing->legalCase; @endphp
<x-page-header :title="__('Hearing result')" :subtitle="bdate($hearing->hearing_date, true)" :back="url()->previous()"/>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card card-pad text-sm space-y-1 h-fit">
        <p class="font-heading text-lg font-bold">{{ $case->case_no }}</p>
        <p>{{ $case->courtLabel() }}</p>
        <p class="text-muted">{{ $case->partiesLabel() }}</p>
        <p><span class="text-muted">{{ __('Client') }}:</span> {{ $case->client?->name }} @if ($case->client) · {{ num($case->client->mobile) }}@endif</p>
        @if ($hearing->purpose)<p><span class="text-muted">{{ __('Purpose') }}:</span> {{ $hearing->purpose }}</p>@endif
        <x-case-status :status="$case->status"/>
    </div>
    <form method="POST" action="{{ route('hearings.result.save', $hearing) }}" class="card card-pad lg:col-span-2 grid gap-4 md:grid-cols-2" x-data="{ disposed: false }">
        @csrf
        <input type="hidden" name="redirect" value="{{ url()->previous() !== url()->current() ? url()->previous() : '' }}">
        <div class="md:col-span-2">
            <x-field name="result" type="textarea" rows="3" :label="__('What happened today?')" :value="$hearing->result" required :placeholder="__('e.g. Witness examined, next date fixed for argument')"/>
            <div class="flex flex-wrap gap-1.5 mt-2">
                @foreach (['সাক্ষ্য গ্রহণ হয়েছে', 'সময়ের আবেদন মঞ্জুর', 'শুনানি মুলতবি', 'আদালত বসেননি', 'জামিন মঞ্জুর', 'জামিন নামঞ্জুর', 'রায় ঘোষণা', 'আদেশ হয়েছে'] as $quick)
                    <button type="button" class="chip text-xs" @click="$el.closest('form').querySelector('[name=result]').value += ($el.closest('form').querySelector('[name=result]').value ? '। ' : '') + '{{ $quick }}'">{{ $quick }}</button>
                @endforeach
            </div>
        </div>
        <div class="md:col-span-2 border-t border-line pt-3"><p class="font-semibold">{{ __('Next hearing') }}</p><p class="hint">{{ __('Leave the date empty if the case is finished. A new hearing and client reminders are created automatically.') }}</p></div>
        <x-field name="next_date" type="date" :label="__('Next date')"/>
        <x-field name="next_time" type="time" :label="__('Time')"/>
        <div class="md:col-span-2">
            <x-field name="next_purpose" :label="__('Purpose')" list="purposes"/>
            <datalist id="purposes">@foreach (\App\Models\Hearing::PURPOSES as $p)<option value="{{ $p }}">@endforeach</datalist>
        </div>
        <x-field name="case_status" type="select" :label="__('Case status')" :options="collect(\App\Models\LegalCase::STATUSES)->map(fn ($l) => __($l))->all()" :value="$case->status"/>
        <div class="flex items-end"><x-field type="checkbox" name="notify_client" :label="__('Send the result to the client by SMS/WhatsApp')" :value="(bool) chamber()?->setting('result_message', true)"/></div>
        <div class="md:col-span-2 flex justify-end"><button class="btn-primary">{{ __('Save result') }}</button></div>
    </form>
</div>
@endsection
