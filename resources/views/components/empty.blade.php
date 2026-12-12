@props(['icon' => 'folder', 'text' => null])
<div class="empty">
    <x-icon :name="$icon" class="size-10 mx-auto mb-2 opacity-40"/>
    <p>{{ $text ?? __('Nothing here yet.') }}</p>
    {{ $slot }}
</div>
