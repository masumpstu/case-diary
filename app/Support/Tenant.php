<?php

namespace App\Support;

use App\Models\Chamber;

class Tenant
{
    protected static ?Chamber $chamber = null;

    public static function set(?Chamber $chamber): void
    {
        static::$chamber = $chamber;
    }

    public static function get(): ?Chamber
    {
        return static::$chamber;
    }

    public static function id(): ?int
    {
        return static::$chamber?->id;
    }

    public static function check(): bool
    {
        return static::$chamber !== null;
    }

    /** Run a callback with a given chamber as the current tenant. */
    public static function run(?Chamber $chamber, callable $callback): mixed
    {
        $previous = static::$chamber;
        static::$chamber = $chamber;
        try {
            return $callback();
        } finally {
            static::$chamber = $previous;
        }
    }
}
