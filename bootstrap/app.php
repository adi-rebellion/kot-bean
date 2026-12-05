<?php

use App\Http\Middleware\EnsureOnlineOrderingOpen;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRestaurantContext;
use App\Http\Middleware\ForcePublicApplicationUrl;
use App\Http\Middleware\ResolveOnlineRestaurant;
use App\Http\Middleware\SetRestaurantTimezone;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            ForcePublicApplicationUrl::class,
            EnsureRestaurantContext::class,
            SetRestaurantTimezone::class,
        ]);

        $middleware->alias([
            'permission' => EnsurePermission::class,
            'restaurant.context' => EnsureRestaurantContext::class,
            'restaurant.timezone' => SetRestaurantTimezone::class,
            'online.restaurant' => ResolveOnlineRestaurant::class,
            'online.open' => EnsureOnlineOrderingOpen::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
