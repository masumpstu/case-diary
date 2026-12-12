@props(['name' => 'court_id', 'value' => null, 'label' => null, 'required' => false, 'textName' => null, 'textValue' => null])
@php
    $selected = old($name, $value) ? \App\Models\Court::find(old($name, $value)) : null;
@endphp
<div x-data="courtPicker({ selected: @js($selected ? ['id' => $selected->id, 'label' => $selected->label()] : null), searchUrl: '{{ route('courts.search') }}', treeUrl: '{{ route('courts.districts') }}', storeUrl: '{{ route('courts.store') }}' })" class="relative" @click.outside="open = false">
    @if ($label)<label class="label">{{ $label }} @if ($required)<span class="text-red-600">*</span>@endif</label>@endif
    <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''">
    <div class="flex gap-2">
        <div class="relative flex-1">
            <input type="text" class="input pr-9" x-model="query" @focus="openList()" @input.debounce.250ms="search()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="choose(results[active])"
                   :placeholder="selected ? selected.label : '{{ __('Type court name in Bangla or English…') }}'" autocomplete="off">
            <button type="button" x-show="selected" @click="clear()" class="absolute right-2 top-1/2 -translate-y-1/2 text-muted"><x-icon name="x" class="size-4"/></button>
        </div>
        <button type="button" class="btn-outline px-3" @click="cascade = !cascade" title="{{ __('Browse by division and district') }}"><x-icon name="list" class="size-5"/></button>
    </div>
    <p class="text-sm mt-1 text-primary font-semibold" x-show="selected" x-text="selected && selected.label"></p>
    <div x-show="open && results.length" x-cloak class="absolute z-30 mt-1 w-full card max-h-72 overflow-y-auto p-1">
        <template x-for="(r, i) in results" :key="r.id">
            <button type="button" @click="choose(r)" :class="i === active ? 'bg-surface-2' : ''" class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-2 text-sm">
                <span x-text="r.label" class="font-semibold"></span>
                <span x-show="r.used" class="badge-amber ml-1">{{ __('Frequently used') }}</span>
                <span x-show="r.custom" class="badge-gray ml-1">{{ __('Custom') }}</span>
            </button>
        </template>
    </div>
    <div x-show="cascade" x-cloak class="card p-3 mt-2 space-y-2" x-init="$watch('cascade', v => v && loadTree())">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <select class="input" x-model="division" @change="district = ''; courts = []">
                <option value="">{{ __('Division') }}</option>
                <template x-for="(d, key) in tree" :key="key"><option :value="key" x-text="d.label"></option></template>
            </select>
            <select class="input" x-model="district" @change="loadDistrict()" :disabled="!division">
                <option value="">{{ __('District') }}</option>
                <template x-for="(label, key) in (tree[division] ? tree[division].districts : {})" :key="key"><option :value="key" x-text="label"></option></template>
            </select>
            <select class="input" @change="choose(courts.find(c => c.id == $event.target.value)); cascade = false" :disabled="!courts.length">
                <option value="">{{ __('Court') }}</option>
                <template x-for="c in courts" :key="c.id"><option :value="c.id" x-text="c.label"></option></template>
            </select>
        </div>
        <div class="flex gap-2 items-end" x-data="{ custom: '' }">
            <input type="text" class="input" x-model="custom" placeholder="{{ __('Not in the list? Add a custom court') }}">
            <button type="button" class="btn-outline" @click="addCustom(custom); custom = ''">{{ __('Add') }}</button>
        </div>
    </div>
    @error($name)<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
