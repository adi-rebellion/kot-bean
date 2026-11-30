<?php

use App\Http\Controllers\Online\OnlineAuthController;
use App\Http\Controllers\Online\OnlineCartController;
use App\Http\Controllers\Online\OnlineMenuController;
use App\Http\Controllers\Online\OnlineOrderController;
use App\Http\Middleware\EnsureOnlineOrderingOpen;
use App\Http\Middleware\ResolveOnlineRestaurant;
use App\Livewire\Online\OrderingPage;
use App\Livewire\Online\TrackOrderPage;
use Illuminate\Support\Facades\Route;

Route::prefix('order/{restaurant:slug}')
    ->middleware([ResolveOnlineRestaurant::class])
    ->group(function (): void {
        Route::livewire('/track/{orderNumber}', TrackOrderPage::class)->name('online.track');

        Route::middleware([EnsureOnlineOrderingOpen::class])->group(function (): void {
            Route::livewire('/', OrderingPage::class)->name('online.order');

            Route::prefix('api/v1')->group(function (): void {
                Route::get('/menu', [OnlineMenuController::class, 'index']);
                Route::get('/cart', [OnlineCartController::class, 'show']);
                Route::post('/cart/items', [OnlineCartController::class, 'addItem']);
                Route::patch('/cart/items/{lineKey}', [OnlineCartController::class, 'updateItem']);
                Route::delete('/cart/items/{lineKey}', [OnlineCartController::class, 'removeItem']);
                Route::post('/cart/promo', [OnlineCartController::class, 'promo']);
                Route::post('/auth/otp', [OnlineAuthController::class, 'sendOtp']);
                Route::post('/auth/verify', [OnlineAuthController::class, 'verify']);
                Route::post('/orders', [OnlineOrderController::class, 'store']);
            });
        });

        Route::get('/api/v1/orders/{orderNumber}', [OnlineOrderController::class, 'show']);
    });
