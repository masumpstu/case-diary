<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Settings
{
    protected static ?array $cache = null;

    public static function all(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }
        if (! Installer::isInstalled()) {
            return static::$cache = [];
        }
        try {
            return static::$cache = Cache::rememberForever('app_settings', function () {
                return Setting::query()->pluck('value', 'key')->map(fn ($v) => json_decode($v, true))->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }
        // support dot keys into json arrays: theme.primary
        if (str_contains($key, '.')) {
            [$root, $rest] = explode('.', $key, 2);
            if (isset($all[$root]) && is_array($all[$root])) {
                return data_get($all[$root], $rest, $default);
            }
        }

        return $default;
    }

    public static function set(string|array $key, mixed $value = null): void
    {
        $pairs = is_array($key) ? $key : [$key => $value];
        foreach ($pairs as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => json_encode($v, JSON_UNESCAPED_UNICODE)]);
        }
        static::flush();
    }

    public static function flush(): void
    {
        static::$cache = null;
        try {
            Cache::forget('app_settings');
        } catch (Throwable) {
        }
    }
}
