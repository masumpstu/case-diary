<?php

namespace App\Support;

class Installer
{
    public static function lockPath(): string
    {
        return storage_path('installed');
    }

    public static function isInstalled(): bool
    {
        if (app()->runningUnitTests()) {
            return ! app()->bound('installer.fresh');
        }

        return file_exists(static::lockPath());
    }

    public static function markInstalled(): void
    {
        file_put_contents(static::lockPath(), 'Installed at '.date('c'));
        Settings::flush();
    }
}
