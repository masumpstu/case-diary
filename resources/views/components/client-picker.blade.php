@props(['name' => 'client_id', 'value' => null, 'label' => null, 'required' => false])
@php $selected = old($name, $value) ? \App\Models\Client::find(old($name, $value)) : null; @endphp
<div x-data="clientPicker({ selected: @js($selected ? ['id' => $selected->id, 'label' => $selected->name.' ('.$selected->mobile.')'] : null), url: '{{ route('clients.lookup') }}' })" class="relative" @click.outside="open = false">
    @if ($label)<label class="label">{{ $label }} @if ($required)<span class="text-red-600">*</span>@endif</label>@endif
    <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''">
    <input type="text" class="input" x-model="query" @focus="open = true; search()" @input.debounce.250ms="search()" :placeholder="selected ? selected.label : '{{ __('Search client by name or mobile…') }}'" autocomplete="off">
    <p class="text-sm mt-1 text-primary font-semibold" x-show="selected" x-text="selected && selected.label"></p>
    <div x-show="open && results.length" x-cloak class="absolute z-30 mt-1 w-full card max-h-64 overflow-y-auto p-1">
        <template x-for="r in results" :key="r.id">
            <button type="button" @click="selected = r; query = ''; open = false; $dispatch('client-selected', r)" class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-2 text-sm" x-text="r.label"></button>
        </template>
    </div>
    @error($name)<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
