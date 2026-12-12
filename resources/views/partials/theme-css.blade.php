@php
    $fontStack = fn ($f) => "'".str_replace("'", '', $f)."', 'Tiro Bangla', 'Noto Sans Bengali', system-ui, sans-serif";
    $customFonts = \App\Support\Installer::isInstalled() ? rescue(fn () => \App\Models\CustomFont::all(), collect(), false) : collect();
    $hexToRgb = function ($hex) { [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x'); return "$r $g $b"; };
@endphp
@font-face { font-family: 'Tiro Bangla'; src: url('{{ asset('fonts/TiroBangla-Regular.ttf') }}') format('truetype'); font-weight: 400 700; font-display: swap; }
@foreach ($customFonts as $font)
@font-face { font-family: '{{ str_replace("'", '', $font->name) }}'; src: url('{{ public_upload_url($font->file) }}') format('{{ $font->format }}'); font-display: swap; }
@endforeach
:root {
    --c-primary: {{ $theme['primary'] }};
    --c-primary-soft: color-mix(in srgb, {{ $theme['primary'] }} 12%, transparent);
    --c-secondary: {{ $theme['secondary'] }};
    --c-accent: {{ $theme['accent'] }};
    --c-bg: {{ $theme['background'] }};
    --c-surface: {{ $theme['surface'] }};
    --c-surface-2: color-mix(in srgb, {{ $theme['background'] }} 70%, {{ $theme['primary'] }} 4%);
    --c-text: {{ $theme['text'] }};
    --c-muted: color-mix(in srgb, {{ $theme['text'] }} 58%, {{ $theme['background'] }});
    --c-line: color-mix(in srgb, {{ $theme['text'] }} 11%, {{ $theme['background'] }});
    --f-heading: {!! $fontStack($theme['heading_font']) !!};
    --f-body: {!! $fontStack($theme['body_font']) !!};
    --fs-mobile: {{ (int) $theme['font_size_mobile'] }}px;
    --fs-desktop: {{ (int) $theme['font_size_desktop'] }}px;
    --lh: {{ (float) $theme['line_height'] }};
    --r-card: {{ (int) $theme['radius'] }}px;
}
.dark {
    --c-primary: color-mix(in srgb, {{ $theme['primary'] }} 70%, white);
    --c-primary-soft: color-mix(in srgb, {{ $theme['primary'] }} 30%, transparent);
    --c-bg: #15130f;
    --c-surface: #1f1c17;
    --c-surface-2: #29251e;
    --c-text: #ece6da;
    --c-muted: #a69e90;
    --c-line: #3a342b;
    color-scheme: dark;
}
