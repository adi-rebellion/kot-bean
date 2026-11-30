<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductVariant;
use App\Models\Restaurant;
use App\Support\OrderItemModifiers;
use InvalidArgumentException;

class OnlineCartService
{
    public function __construct(
        private readonly OnlineMenuService $menuService,
    ) {}

    /** @return array{items: list<array<string, mixed>>, promo_code: ?string} */
    public function get(Restaurant $restaurant): array
    {
        return $this->cartPayload($restaurant->id);
    }

    /**
     * @param  array{product_id: int, product_variant_id?: int|null, quantity?: int, modifier_addon_ids?: list<int>, notes?: ?string}  $input
     * @return array{items: list<array<string, mixed>>, promo_code: ?string}
     */
    public function addItem(Restaurant $restaurant, array $input): array
    {
        $productId = (int) ($input['product_id'] ?? 0);
        $variantId = isset($input['product_variant_id']) ? (int) $input['product_variant_id'] : null;
        $quantity = max(1, (int) ($input['quantity'] ?? 1));
        $addonIds = collect($input['modifier_addon_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();
        $notes = isset($input['notes']) ? trim((string) $input['notes']) : null;

        $product = Product::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereKey($productId)
            ->first();

        if (! $product || ! $this->menuService->isProductOrderable($product)) {
            throw new InvalidArgumentException('This item is not available for online ordering.');
        }

        $variant = null;
        if ($product->has_variants) {
            if ($variantId === null) {
                throw new InvalidArgumentException('Select a variant for this item.');
            }

            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->whereKey($variantId)
                ->first();

            if (! $variant || ! $variant->is_available) {
                throw new InvalidArgumentException('Selected variant is not available.');
            }
        }

        app(InventoryService::class)->checkAvailability($product, $quantity, $variant) || throw new InvalidArgumentException('Not enough stock for this item.');

        $modifiers = $this->resolveModifiers($product, $addonIds);

        $cart = $this->cartPayload($restaurant->id);
        $lineKey = $this->lineKey($productId, $variantId, $modifiers, $notes);

        $existingIndex = collect($cart['items'])->search(fn (array $row) => ($row['line_key'] ?? '') === $lineKey);

        if ($existingIndex !== false) {
            $cart['items'][$existingIndex]['quantity'] += $quantity;
        } else {
            $cart['items'][] = [
                'line_key' => $lineKey,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
                'modifiers' => $modifiers,
                'notes' => $notes,
            ];
        }

        $this->persist($restaurant->id, $cart);

        return $this->hydrate($restaurant, $cart);
    }

    public function updateQuantity(Restaurant $restaurant, string $lineKey, int $quantity): array
    {
        if ($quantity < 1) {
            return $this->removeLine($restaurant, $lineKey);
        }

        $cart = $this->cartPayload($restaurant->id);
        $index = collect($cart['items'])->search(fn (array $row) => $row['line_key'] === $lineKey);

        if ($index === false) {
            throw new InvalidArgumentException('Cart line not found.');
        }

        $line = $cart['items'][$index];
        $product = Product::query()->where('restaurant_id', $restaurant->id)->findOrFail($line['product_id']);
        $variant = isset($line['product_variant_id'])
            ? ProductVariant::query()->find($line['product_variant_id'])
            : null;

        if (! app(InventoryService::class)->checkAvailability($product, $quantity, $variant)) {
            throw new InvalidArgumentException('Not enough stock for this quantity.');
        }

        $cart['items'][$index]['quantity'] = $quantity;
        $this->persist($restaurant->id, $cart);

        return $this->hydrate($restaurant, $cart);
    }

    public function removeLine(Restaurant $restaurant, string $lineKey): array
    {
        $cart = $this->cartPayload($restaurant->id);
        $cart['items'] = collect($cart['items'])
            ->reject(fn (array $row) => $row['line_key'] === $lineKey)
            ->values()
            ->all();

        $this->persist($restaurant->id, $cart);

        return $this->hydrate($restaurant, $cart);
    }

    public function setPromoCode(Restaurant $restaurant, ?string $code): array
    {
        $cart = $this->cartPayload($restaurant->id);
        $cart['promo_code'] = $code !== null && trim($code) !== '' ? strtoupper(trim($code)) : null;
        $this->persist($restaurant->id, $cart);

        return $this->hydrate($restaurant, $cart);
    }

    public function clear(Restaurant $restaurant): void
    {
        session()->forget($this->sessionKey($restaurant->id));
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<array{product: Product, variant: ?ProductVariant, quantity: int, modifiers: array, notes: ?string}>
     */
    public function resolveCartLines(Restaurant $restaurant, array $lines): array
    {
        $resolved = [];

        foreach ($lines as $line) {
            $product = Product::query()
                ->where('restaurant_id', $restaurant->id)
                ->findOrFail((int) $line['product_id']);

            if (! $this->menuService->isProductOrderable($product)) {
                throw new InvalidArgumentException("{$product->name} is no longer available online.");
            }

            $variant = null;
            if (! empty($line['product_variant_id'])) {
                $variant = ProductVariant::query()->findOrFail((int) $line['product_variant_id']);
            }

            $quantity = (int) $line['quantity'];
            if (! app(InventoryService::class)->checkAvailability($product, $quantity, $variant)) {
                throw new InvalidArgumentException("Not enough stock for {$product->name}.");
            }

            $resolved[] = [
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'modifiers' => $line['modifiers'] ?? [],
                'notes' => $line['notes'] ?? null,
            ];
        }

        return $resolved;
    }

    /** @return array{items: list<array<string, mixed>>, promo_code: ?string, subtotal: float, tax_amount: float, total: float} */
    public function hydrate(Restaurant $restaurant, ?array $cart = null): array
    {
        $cart ??= $this->cartPayload($restaurant->id);

        $items = [];
        $subtotal = 0.0;
        $taxAmount = 0.0;

        foreach ($cart['items'] as $line) {
            $product = Product::query()
                ->where('restaurant_id', $restaurant->id)
                ->with(['category'])
                ->find($line['product_id'] ?? 0);

            if (! $product) {
                continue;
            }

            $variant = isset($line['product_variant_id'])
                ? ProductVariant::query()->find($line['product_variant_id'])
                : null;

            $modifiers = $line['modifiers'] ?? [];
            $quantity = (int) $line['quantity'];
            $unitPrice = (float) ($variant?->price ?? $product->price) + OrderItemModifiers::addonTotal($modifiers);
            $taxRate = (float) ($product->tax_rate ?? $restaurant->default_tax_rate ?? 0);
            $lineSubtotal = round($unitPrice * $quantity, 2);
            $lineTax = round($lineSubtotal * ($taxRate / 100), 2);

            $subtotal += $lineSubtotal;
            $taxAmount += $lineTax;

            $items[] = [
                'line_key' => $line['line_key'],
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_variant_id' => $variant?->id,
                'variant_name' => $variant?->name,
                'quantity' => $quantity,
                'unit_price' => round($unitPrice, 2),
                'modifiers' => $modifiers,
                'notes' => $line['notes'] ?? null,
                'line_total' => round($lineSubtotal + $lineTax, 2),
            ];
        }

        return [
            'items' => $items,
            'promo_code' => $cart['promo_code'] ?? null,
            'subtotal' => round($subtotal, 2),
            'tax_amount' => round($taxAmount, 2),
            'total' => round($subtotal + $taxAmount, 2),
        ];
    }

    /** @param  list<int>  $addonIds */
    private function resolveModifiers(Product $product, array $addonIds): array
    {
        if ($addonIds === []) {
            return [];
        }

        $addons = ProductAddon::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $addonIds)
            ->where('is_available', true)
            ->get();

        if ($addons->count() !== count($addonIds)) {
            throw new InvalidArgumentException('One or more add-ons are invalid.');
        }

        return $addons
            ->map(fn (ProductAddon $addon): array => [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'price' => (float) $addon->price,
            ])
            ->values()
            ->all();
    }

    private function lineKey(int $productId, ?int $variantId, array $modifiers, ?string $notes): string
    {
        return hash('sha256', implode('|', [
            $productId,
            $variantId ?? 0,
            OrderItemModifiers::fingerprint($modifiers) ?? '',
            $notes ?? '',
        ]));
    }

    /** @return array{items: list<array<string, mixed>>, promo_code: ?string} */
    private function cartPayload(int $restaurantId): array
    {
        /** @var array{items?: list<array<string, mixed>>, promo_code?: ?string}|null $cart */
        $cart = session()->get($this->sessionKey($restaurantId));

        return [
            'items' => $cart['items'] ?? [],
            'promo_code' => $cart['promo_code'] ?? null,
        ];
    }

    /** @param  array{items: list<array<string, mixed>>, promo_code: ?string}  $cart */
    private function persist(int $restaurantId, array $cart): void
    {
        session()->put($this->sessionKey($restaurantId), $cart);
    }

    private function sessionKey(int $restaurantId): string
    {
        return sprintf('online_cart_%d', $restaurantId);
    }
}
