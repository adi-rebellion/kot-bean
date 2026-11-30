<?php

namespace App\Http\Controllers\Online;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Online\Concerns\ResolvesOnlineRestaurant;
use App\Models\Restaurant;
use App\Services\OnlineMenuService;
use App\Support\OnlineOrderingSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnlineMenuController extends Controller
{
    use ResolvesOnlineRestaurant;

    public function __construct(private readonly OnlineMenuService $menuService) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->restaurant($request);
        $settings = OnlineOrderingSettings::forRestaurant($restaurant);

        $categories = $this->menuService->categoriesWithProducts($restaurant)
            ->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'products' => $category->products->map(fn ($product) => $this->productPayload($product, $restaurant))->values(),
            ]);

        return response()->json([
            'restaurant' => [
                'name' => $restaurant->name,
                'slug' => $restaurant->slug,
                'logo_url' => $restaurant->logoUrl(),
                'theme_color' => $restaurant->themeColor(),
            ],
            'pickup_instructions' => $settings->pickupInstructions(),
            'categories' => $categories,
        ]);
    }

    private function productPayload($product, Restaurant $restaurant): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'image_url' => $product->image_url,
            'price' => (float) $product->effective_price,
            'has_variants' => (bool) $product->has_variants,
            'preparation_time' => $product->preparation_time,
            'variants' => $product->has_variants
                ? $product->variants->map(fn ($variant) => [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'price' => (float) $variant->price,
                ])->values()
                : [],
            'addons' => $product->addons->map(fn ($addon) => [
                'id' => $addon->id,
                'name' => $addon->name,
                'price' => (float) $addon->price,
            ])->values(),
            'tax_rate' => (float) ($product->tax_rate ?? $restaurant->default_tax_rate ?? 0),
        ];
    }
}
