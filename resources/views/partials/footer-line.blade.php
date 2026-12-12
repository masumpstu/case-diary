<div class="flex flex-wrap items-center justify-between gap-3">
    <span>© {{ num(now()->year) }} {{ $site['name'] }}@if ($site['address']) · {{ $site['address'] }}@endif @if ($site['phone']) · {{ num($site['phone']) }}@endif</span>
    <span class="flex gap-3">
        @foreach (['facebook' => 'facebook', 'youtube' => 'youtube', 'website' => 'globe', 'linkedin' => 'link'] as $k => $icon)
            @if (! empty($site['social'][$k]))<a href="{{ $site['social'][$k] }}" target="_blank" rel="noopener" class="hover:text-primary"><x-icon :name="$icon" class="size-4"/></a>@endif
        @endforeach
    </span>
</div>
