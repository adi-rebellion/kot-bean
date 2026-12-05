<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use App\Support\Timezones;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveOnlineRestaurant
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->route('restaurant');

        if (! $restaurant instanceof Restaurant) {
            $slug = is_string($restaurant) ? $restaurant : $request->route('restaurant');
            $restaurant = Restaurant::query()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->firstOrFail();
        }

        if (! $restaurant->is_active) {
            abort(404);
        }

        $request->attributes->set('online_restaurant', $restaurant);
        $request->route()->setParameter('restaurant', $restaurant);

        $timezone = Timezones::resolve($restaurant->timezone);
        config([
            'app.timezone' => $timezone,
            'app.display_timezone' => $timezone,
        ]);
        date_default_timezone_set($timezone);

        return $next($request);
    }
}
