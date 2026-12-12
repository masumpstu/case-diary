<footer class="bg-primary text-white/90 mt-10">
    <div class="max-w-6xl mx-auto px-4 py-10 grid gap-8 md:grid-cols-3">
        <div>
            <p class="font-heading text-xl font-bold text-white">{{ $site['name'] }}</p>
            <p class="text-sm mt-1 text-white/75">{{ $site['tagline'] }}</p>
            <div class="flex gap-3 mt-4">
                @foreach (['facebook' => 'facebook', 'youtube' => 'youtube', 'website' => 'globe', 'linkedin' => 'link'] as $k => $icon)
                    @if (! empty($site['social'][$k]))<a href="{{ $site['social'][$k] }}" target="_blank" rel="noopener" class="grid place-items-center size-9 rounded-full bg-white/10 hover:bg-white/20"><x-icon :name="$icon" class="size-4"/></a>@endif
                @endforeach
            </div>
        </div>
        <div class="text-sm space-y-2">
            @if ($site['address'])<p class="flex gap-2"><x-icon name="map-pin" class="size-4 mt-1 shrink-0"/> {{ $site['address'] }}</p>@endif
            @if ($site['phone'])<p class="flex gap-2"><x-icon name="phone" class="size-4 mt-1 shrink-0"/> <a href="tel:{{ $site['phone'] }}">{{ num($site['phone']) }}</a></p>@endif
            @if ($site['email'])<p class="flex gap-2"><x-icon name="mail" class="size-4 mt-1 shrink-0"/> <a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></p>@endif
        </div>
        <div>
            @if ($site['map_embed'])
                <iframe src="{{ $site['map_embed'] }}" class="w-full h-40 rounded-xl border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Map') }}"></iframe>
            @endif
        </div>
    </div>
    <div class="border-t border-white/10 text-center text-xs py-3 text-white/60">© {{ num(now()->year) }} {{ $site['name'] }}. {{ setting('site.footer_text', __('All rights reserved.')) }}</div>
</footer>
