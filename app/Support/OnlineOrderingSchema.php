<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

class OnlineOrderingSchema
{
    public static function productsHaveOnlineFlag(): bool
    {
        return Schema::hasColumn('products', 'is_online_orderable');
    }

    public static function ordersHaveSource(): bool
    {
        return Schema::hasColumn('orders', 'source');
    }

    public static function isReady(): bool
    {
        return self::productsHaveOnlineFlag() && self::ordersHaveSource();
    }
}
