<?php

namespace App\Http\Controllers\Online;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Online\Concerns\ResolvesOnlineRestaurant;
use App\Services\OnlineCartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OnlineCartController extends Controller
{
    use ResolvesOnlineRestaurant;

    public function __construct(private readonly OnlineCartService $cartService) {}

    public function show(Request $request): JsonResponse
    {
        $restaurant = $this->restaurant($request);

        return response()->json($this->cartService->hydrate($restaurant));
    }

    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|integer|min:1',
            'product_variant_id' => 'nullable|integer|min:1',
            'quantity' => 'nullable|integer|min:1|max:99',
            'modifier_addon_ids' => 'nullable|array',
            'modifier_addon_ids.*' => 'integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $cart = $this->cartService->addItem($this->restaurant($request), $data);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($cart);
    }

    public function updateItem(Request $request, string $lineKey): JsonResponse
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:0|max:99',
        ]);

        try {
            $cart = $this->cartService->updateQuantity(
                $this->restaurant($request),
                $lineKey,
                (int) $data['quantity'],
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($cart);
    }

    public function removeItem(Request $request, string $lineKey): JsonResponse
    {
        $cart = $this->cartService->removeLine($this->restaurant($request), $lineKey);

        return response()->json($cart);
    }

    public function promo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'promo_code' => 'nullable|string|max:50',
        ]);

        $cart = $this->cartService->setPromoCode(
            $this->restaurant($request),
            $data['promo_code'] ?? null,
        );

        return response()->json($cart);
    }
}
