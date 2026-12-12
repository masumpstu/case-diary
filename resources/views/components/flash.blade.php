<div class="space-y-2" x-data>
    @foreach (['success' => 'badge-green', 'status' => 'badge-green', 'error' => 'badge-red', 'warning' => 'badge-amber'] as $key => $cls)
        @if (session($key))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)" x-transition
                 class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ in_array($key, ['error']) ? 'border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900 dark:text-red-300' : ($key === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:border-amber-900 dark:text-amber-200' : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900 dark:text-emerald-300') }}">
                <x-icon :name="$key === 'error' ? 'alert' : 'check-circle'" class="size-5 shrink-0 mt-0.5"/>
                <div class="flex-1">{{ session($key) }}</div>
                <button type="button" @click="show = false" class="opacity-60 hover:opacity-100"><x-icon name="x" class="size-4"/></button>
            </div>
        @endif
    @endforeach
    @if (session('receipt_url'))
        <a href="{{ session('receipt_url') }}" target="_blank" class="btn-outline btn-sm"><x-icon name="receipt" class="size-4"/> {{ __('Print receipt') }}</a>
    @endif
    @if (session('wa_link'))
        <a href="{{ session('wa_link') }}" target="_blank" rel="noopener" class="btn-wa btn-sm"><x-icon name="whatsapp" class="size-4"/> {{ __('Open in WhatsApp') }}</a>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:bg-red-950/40 dark:border-red-900 dark:text-red-300">
            <p class="font-semibold">{{ __('Please fix the following:') }}</p>
            <ul class="list-disc ml-5 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
</div>
