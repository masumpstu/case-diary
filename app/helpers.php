<?php

use App\Support\Bangla;
use App\Support\Settings;
use App\Support\Tenant;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('num')) {
    function num(string|int|float|null $value): string
    {
        return Bangla::num($value);
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return Bangla::money($amount);
    }
}

if (! function_exists('bdate')) {
    function bdate($date, bool $withDay = false): string
    {
        return Bangla::date($date, $withDay);
    }
}

if (! function_exists('chamber')) {
    function chamber(): ?App\Models\Chamber
    {
        return Tenant::get();
    }
}

if (! function_exists('public_upload_url')) {
    function public_upload_url(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return asset('uploads/'.ltrim($path, '/'));
    }
}

if (! function_exists('human_bytes')) {
    function human_bytes(int|float|null $bytes): string
    {
        $bytes = (float) $bytes;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < 3) {
            $bytes /= 1024;
            $i++;
        }

        return num(round($bytes, $i > 1 ? 1 : 0)).' '.$units[$i];
    }
}
