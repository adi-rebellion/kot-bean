<?php

namespace App\Http\Middleware;

use App\Support\RestaurantTime;
use App\Support\Timezones;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetRestaurantTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        $timezone = Timezones::resolve($request->user()?->restaurant?->timezone);

        config([
            'app.timezone' => $timezone,
            'app.display_timezone' => $timezone,
        ]);
        date_default_timezone_set($timezone);

        if (config('database.default') === 'mysql') {
            try {
                DB::statement('SET time_zone = ?', [RestaurantTime::mysqlOffset()]);
            } catch (\Throwable) {
                // Session timezone is optional; PHP-side boundaries still use app.timezone.
            }
        }

        View::share([
            'restaurantTimezone' => $timezone,
            'restaurantTimezoneLabel' => Timezones::labelFor($timezone),
            'restaurantTimezoneAbbrev' => Timezones::abbreviation($timezone),
            'restaurantLocalTime' => now()->format('g:i A'),
        ]);

        return $next($request);
    }
}
