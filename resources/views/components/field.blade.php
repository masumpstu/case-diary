@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'options' => null, 'hint' => null, 'required' => false, 'placeholder' => null, 'rows' => 3, 'empty' => null])
@php
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $current = old($dotName, $value);
    $id = 'f_'.str_replace(['[', ']', '.'], '_', $name);
@endphp
<div {{ $attributes->only('class')->merge(['class' => '']) }}>
    @if ($label && $type !== 'checkbox')
        <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-red-600">*</span>@endif</label>
    @endif
    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) {{ $attributes->except('class') }}>
            @if ($empty !== null)<option value="">{{ $empty }}</option>@endif
            @foreach ((array) $options as $k => $v)
                <option value="{{ $k }}" @selected((string) $current === (string) $k)>{{ $v }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="input" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->except('class') }}>{{ $current }}</textarea>
    @elseif ($type === 'checkbox')
        <label class="inline-flex items-center gap-2 cursor-pointer select-none py-1">
            <input type="hidden" name="{{ $name }}" value="0">
            <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" class="checkbox" @checked((bool) $current) {{ $attributes->except('class') }}>
            <span class="text-sm font-medium">{{ $label }}</span>
        </label>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @if ($type !== 'file' && $type !== 'password') value="{{ $current instanceof \DateTimeInterface ? $current->format($type === 'datetime-local' ? 'Y-m-d\TH:i' : ($type === 'time' ? 'H:i' : 'Y-m-d')) : $current }}" @endif class="input" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->except('class') }}>
    @endif
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($dotName)<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
