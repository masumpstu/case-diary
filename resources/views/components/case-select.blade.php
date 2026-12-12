@props(['name' => 'legal_case_id', 'case' => null, 'label' => null, 'required' => false])
@php $initial = $case ? ['id' => $case->id, 'label' => $case->case_no.' — '.($case->client?->name ?? '')] : null; @endphp
<div x-data="casePicker('{{ route('search') }}', @js($initial))">
    <label class="label">{{ $label ?? __('Case') }} @if ($required)<span class="text-red-600">*</span>@endif</label>
    <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''">
    <div class="relative">
        <input type="text" class="input" x-model="q" @input.debounce.300ms="run()" :placeholder="selected ? selected.label : '{{ __('Search case number or party…') }}'">
        <button type="button" class="absolute end-2 top-1/2 -translate-y-1/2 text-muted" x-show="selected" x-cloak @click="selected = null" aria-label="{{ __('Clear') }}">&times;</button>
    </div>
    <div class="card mt-1 p-1" x-show="results.length" x-cloak>
        <template x-for="r in results"><button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-surface-2" @click="selected = r; results = []; q = ''" x-text="r.label"></button></template>
    </div>
    <p class="mt-1 text-sm font-semibold text-primary" x-show="selected" x-cloak x-text="selected && selected.label"></p>
    @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
