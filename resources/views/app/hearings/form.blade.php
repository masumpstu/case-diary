@extends('layouts.app', ['title' => $hearing->exists ? __('Edit hearing') : __('Add hearing')])
@section('content')
<x-page-header :title="$hearing->exists ? __('Edit hearing') : __('Add hearing')" :back="$case ? route('cases.show', $case) : route('hearings.index')"/>
<form method="POST" action="{{ $hearing->exists ? route('hearings.update', $hearing) : route('hearings.store') }}" class="card card-pad grid gap-4 md:grid-cols-2 max-w-3xl">
    @csrf @if ($hearing->exists) @method('PUT') @endif
    @if ($case)
        <input type="hidden" name="legal_case_id" value="{{ $case->id }}">
        <div class="md:col-span-2 rounded-xl bg-surface-2 p-3 text-sm"><span class="font-semibold">{{ $case->case_no }}</span> · {{ $case->courtLabel() }} · {{ $case->client?->name }}</div>
    @else
        <div class="md:col-span-2" x-data="casePicker('{{ route('search') }}')">
            <label class="label">{{ __('Case') }} <span class="text-red-600">*</span></label>
            <input type="hidden" name="legal_case_id" :value="selected ? selected.id : '{{ old('legal_case_id') }}'">
            <input type="text" class="input" x-model="q" @input.debounce.300ms="run()" :placeholder="selected ? selected.label : '{{ __('Search case number or party…') }}'">
            <div class="card mt-1 p-1" x-show="results.length" x-cloak>
                <template x-for="r in results"><button type="button" class="block w-full text-left px-3 py-2 rounded-lg hover:bg-surface-2 text-sm" @click="selected = r; results = []; q = ''" x-text="r.label"></button></template>
            </div>
            <p class="text-sm text-primary font-semibold mt-1" x-show="selected" x-text="selected && selected.label"></p>
            @error('legal_case_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
    @endif
    <x-field name="hearing_date" type="date" :label="__('Hearing date')" :value="$hearing->hearing_date" required/>
    <x-field name="hearing_time" type="time" :label="__('Time')" :value="$hearing->hearing_time"/>
    <div class="md:col-span-2">
        <x-field name="purpose" :label="__('Purpose')" :value="$hearing->purpose" list="purposes"/>
        <datalist id="purposes">@foreach (\App\Models\Hearing::PURPOSES as $p)<option value="{{ $p }}">@endforeach</datalist>
    </div>
    <div class="md:col-span-2 flex justify-between gap-2">
        @if ($hearing->exists)<x-delete-button :action="route('hearings.destroy', $hearing)" :label="__('Delete')"/>@else<span></span>@endif
        <button class="btn-primary">{{ __('Save') }}</button>
    </div>
</form>
@endsection
