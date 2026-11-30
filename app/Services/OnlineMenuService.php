<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use App\Support\OnlineOrderingSchema;
use Illuminate\Support\Collection;

class OnlineMenuService
{
    public function isProductOrderable(Product $product): bool
    {
        if (! $product->is_available) {
            return false;
        }

        if (OnlineOrderingSchema::productsHaveOnlineFlag() && ! $product->is_online_orderable) {
            return false;
        }

        return $product->isOrderable();
    }

    /** @return Collection<int, Category> */
    public function categoriesWithProducts(Restaurant $restaurant): Collection
    {
        return Category::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with([
                'products' => fn ($query) => $query
                    ->where('is_available', true)
                    ->when(
                        OnlineOrderingSchema::productsHaveOnlineFlag(),
                        fn ($q) => $q->where('is_online_orderable', true),
                    )
                    ->orderBy('sort_order')
                    ->with(['variants' => fn ($q) => $q->where('is_available', true)->orderBy('sort_order'), 'addons' => fn ($q) => $q->where('is_available', true)->orderBy('sort_order')]),
            ])
            ->get()
            ->map(function (Category $category): Category {
                $category->setRelation(
                    'products',
                    $category->products->filter(fn (Product $product) => $this->isProductOrderable($product))->values(),
                );

                return $category;
            })
            ->filter(fn (Category $category) => $category->products->isNotEmpty())
            ->values();
    }

    public function productForRestaurant(Restaurant $restaurant, int $productId): ?Product
    {
        $product = Product::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereKey($productId)
            ->with(['variants', 'addons'])
            ->first();

        if (! $product || ! $this->isProductOrderable($product)) {
            return null;
        }

        return $product;
    }
}
