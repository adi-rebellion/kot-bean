<?php

namespace App\Http\Controllers\Online\Concerns;

use App\Models\Restaurant;
use Illuminate\Http\Request;

trait ResolvesOnlineRestaurant
{
    protected function restaurant(Request $request): Restaurant
    {
        $restaurant = $request->attributes->get('online_restaurant');

        if (! $restaurant instanceof Restaurant) {
            abort(404);
        }

        return $restaurant;
    }
}
