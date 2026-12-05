<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class RestaurantTime
{
    public static function displayTimezone(): string
    {
        $fromConfig = config('app.display_timezone');

        if (is_string($fromConfig) && $fromConfig !== '') {
            return Timezones::resolve($fromConfig);
        }

        return Timezones::resolve(
            auth()->user()?->restaurant?->timezone ?? config('app.timezone'),
        );
    }

    public static function now(): Carbon
    {
        return Carbon::now(self::displayTimezone());
    }

    public static function inDisplayTimezone(CarbonInterface $moment): Carbon
    {
        return Carbon::instance($moment)->timezone(self::displayTimezone());
    }

    public static function format(?CarbonInterface $moment, string $pattern = 'M j, g:i A'): string
    {
        if ($moment === null) {
            return '';
        }

        return self::inDisplayTimezone($moment)->format($pattern);
    }

    public static function mysqlOffset(): string
    {
        return self::now()->format('P');
    }
}
