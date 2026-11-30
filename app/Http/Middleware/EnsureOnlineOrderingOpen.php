<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnlineOrderingOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->attributes->get('online_restaurant');

        if (! $restaurant instanceof Restaurant) {
            abort(404);
        }

        if (! $restaurant->onlineOrderingEnabled()) {
            return $this->respondClosed($request, 'Online pickup ordering is not enabled for this location.');
        }

        if (! $restaurant->isOnlineOrderingOpen()) {
            return $this->respondClosed($request, 'Online pickup is closed right now. Please check our opening hours.');
        }

        return $next($request);
    }

    private function respondClosed(Request $request, string $message): Response
    {
        if ($request->is('*/api/*') || $request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        abort(403, $message);
    }
}
