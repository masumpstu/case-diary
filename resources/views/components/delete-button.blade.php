@props(['action', 'label' => null, 'confirm' => null, 'small' => true])
<form method="POST" action="{{ $action }}" class="inline" onsubmit="return confirm(@js($confirm ?? __('Are you sure you want to delete this?')))">
    @csrf @method('DELETE')
    <button type="submit" class="{{ $small ? 'btn-sm' : '' }} btn text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40" title="{{ __('Delete') }}"><x-icon name="trash" class="size-4"/>@if ($label) {{ $label }} @endif</button>
</form>
