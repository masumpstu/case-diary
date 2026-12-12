<?php

namespace App\Support;

class Theme
{
    public const FONTS = [
        'Tiro Bangla' => 'local',
        'Noto Serif Bengali' => 'google',
        'Noto Sans Bengali' => 'google',
        'Hind Siliguri' => 'google',
        'Anek Bangla' => 'google',
        'Baloo Da 2' => 'google',
        'Mina' => 'google',
        'Atma' => 'google',
        'Galada' => 'google',
        'Inter' => 'google',
    ];

    public const PRESETS = [
        'court_green' => ['label' => 'Court Green', 'primary' => '#14532d', 'secondary' => '#a16207', 'accent' => '#0f766e', 'background' => '#faf7f0', 'surface' => '#ffffff', 'text' => '#1f2937'],
        'royal_blue' => ['label' => 'Royal Blue', 'primary' => '#1e3a8a', 'secondary' => '#b45309', 'accent' => '#0369a1', 'background' => '#f8f6f1', 'surface' => '#ffffff', 'text' => '#1e293b'],
        'maroon' => ['label' => 'Maroon', 'primary' => '#7f1d1d', 'secondary' => '#92400e', 'accent' => '#9f1239', 'background' => '#fbf7f2', 'surface' => '#ffffff', 'text' => '#292524'],
        'teal' => ['label' => 'Teal', 'primary' => '#115e59', 'secondary' => '#c2410c', 'accent' => '#0e7490', 'background' => '#f6f8f5', 'surface' => '#ffffff', 'text' => '#1f2937'],
        'charcoal' => ['label' => 'Charcoal Gold', 'primary' => '#27272a', 'secondary' => '#ca8a04', 'accent' => '#a16207', 'background' => '#f7f5ef', 'surface' => '#ffffff', 'text' => '#18181b'],
        'purple' => ['label' => 'Purple', 'primary' => '#5b21b6', 'secondary' => '#be185d', 'accent' => '#7c3aed', 'background' => '#f9f7f3', 'surface' => '#ffffff', 'text' => '#1f2937'],
    ];

    public static function defaults(): array
    {
        return [
            'preset' => 'court_green',
            ...collect(self::PRESETS['court_green'])->except('label')->all(),
            'heading_font' => 'Tiro Bangla',
            'body_font' => 'Tiro Bangla',
            'font_size_desktop' => 16,
            'font_size_mobile' => 15,
            'line_height' => 1.75,
            'radius' => 14,
            'show_font_controls' => true,
            'numerals' => 'bn',
            'bangla_calendar' => false,
            'dark_mode' => 'light', // light, dark, auto
            'show_dark_toggle' => true,
        ];
    }

    public static function current(): array
    {
        return array_merge(static::defaults(), (array) Settings::get('theme', []));
    }

    public static function googleFontsUrl(array $theme): ?string
    {
        $families = collect([$theme['heading_font'], $theme['body_font']])
            ->unique()
            ->filter(fn ($f) => (self::FONTS[$f] ?? null) === 'google')
            ->map(fn ($f) => 'family='.str_replace(' ', '+', $f).':wght@400;600;700')
            ->implode('&');

        return $families ? 'https://fonts.googleapis.com/css2?'.$families.'&display=swap' : null;
    }

    /** Pick prominent colours from an image using GD. */
    public static function paletteFromImage(string $path): array
    {
        if (! function_exists('imagecreatefromstring') || ! is_file($path)) {
            return [];
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (! $img) {
            return [];
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $buckets = [];
        $step = max(1, (int) floor(min($w, $h) / 60));
        for ($x = 0; $x < $w; $x += $step) {
            for ($y = 0; $y < $h; $y += $step) {
                $rgba = imagecolorat($img, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                if ($a > 100) {
                    continue;
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $max = max($r, $g, $b);
                $min = min($r, $g, $b);
                if ($max > 235 && $min > 235) {
                    continue; // near white
                }
                if ($max < 25) {
                    continue; // near black
                }
                $key = sprintf('%02x%02x%02x', intdiv($r, 32) * 32, intdiv($g, 32) * 32, intdiv($b, 32) * 32);
                $sat = $max === 0 ? 0 : ($max - $min) / $max;
                $buckets[$key] ??= ['n' => 0, 'r' => 0, 'g' => 0, 'b' => 0, 's' => 0];
                $buckets[$key]['n']++;
                $buckets[$key]['r'] += $r;
                $buckets[$key]['g'] += $g;
                $buckets[$key]['b'] += $b;
                $buckets[$key]['s'] += $sat;
            }
        }
        imagedestroy($img);
        uasort($buckets, fn ($a, $b) => ($b['n'] * (0.5 + $b['s'] / max(1, $b['n']))) <=> ($a['n'] * (0.5 + $a['s'] / max(1, $a['n']))));
        $colors = [];
        foreach (array_slice($buckets, 0, 6) as $bucket) {
            $colors[] = sprintf('#%02x%02x%02x', $bucket['r'] / $bucket['n'], $bucket['g'] / $bucket['n'], $bucket['b'] / $bucket['n']);
        }

        return $colors;
    }

    public static function themeFromImage(string $path): ?array
    {
        $colors = static::paletteFromImage($path);
        if (! $colors) {
            return null;
        }
        $primary = static::darken($colors[0], 0.15);
        $secondary = $colors[1] ?? static::shift($colors[0]);

        return ['primary' => $primary, 'secondary' => $secondary, 'accent' => $colors[2] ?? $secondary];
    }

    public static function darken(string $hex, float $amount): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return sprintf('#%02x%02x%02x', $r * (1 - $amount), $g * (1 - $amount), $b * (1 - $amount));
    }

    protected static function shift(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return sprintf('#%02x%02x%02x', $b, $r, $g);
    }
}
