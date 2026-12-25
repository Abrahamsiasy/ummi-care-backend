<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class Today
{
    private static ?CarbonImmutable $frozen = null;

    public static function date(): CarbonImmutable
    {
        if (self::$frozen !== null) {
            return self::$frozen;
        }

        $timezone = (string) config('app.display_timezone', 'Africa/Juba');

        return CarbonImmutable::now($timezone)->startOfDay();
    }

    public static function freeze(CarbonImmutable|string $date): void
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        self::$frozen = $date instanceof CarbonImmutable
            ? $date->timezone($timezone)->startOfDay()
            : CarbonImmutable::parse($date, $timezone)->startOfDay();
    }

    public static function unfreeze(): void
    {
        self::$frozen = null;
    }

    public static function parse(mixed $date): CarbonImmutable
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');

        if ($date instanceof \DateTimeInterface) {
            return CarbonImmutable::parse($date->format('Y-m-d'), $timezone)->startOfDay();
        }

        return CarbonImmutable::parse((string) $date, $timezone)->startOfDay();
    }
}
