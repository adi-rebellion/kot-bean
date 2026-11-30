<?php

namespace App\Livewire\Online;

use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\Restaurant;
use App\Services\OnlineCartService;
use App\Services\OnlineCustomerVerificationService;
use App\Services\OnlineMenuService;
use App\Services\OnlineOrderPlacementService;
use App\Support\OnlineOrderingSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.online')]
class OrderingPage extends Component
{
    public Restaurant $restaurant;

    public string $step = 'menu';

    public string $customerName = '';

    public string $customerEmail = '';

    public string $otpCode = '';

    public string $promoCode = '';

    public string $orderNotes = '';

    public ?string $idempotencyKey = null;

    public string $errorMessage = '';

    public string $successMessage = '';

    /** @var array<string, mixed>|null */
    public ?array $placedOrder = null;

    public ?string $trackingUrl = null;

    public bool $showCustomizeModal = false;

    public ?int $customizeProductId = null;

    public ?int $selectedVariantId = null;

    /** @var array<int, int> */
    public array $selectedAddonIds = [];

    public string $customizeNotes = '';

    public function mount(Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant;
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function getTitle(): string
    {
        return $this->restaurant->name;
    }

    public function goToCart(): void
    {
        $cart = app(OnlineCartService::class)->hydrate($this->restaurant);
        if ($cart['items'] === []) {
            $this->errorMessage = 'Add at least one item first.';

            return;
        }

        $this->errorMessage = '';
        $this->step = 'cart';
    }

    public function applyPromo(): void
    {
        try {
            app(OnlineCartService::class)->setPromoCode($this->restaurant, $this->promoCode ?: null);
            $this->successMessage = 'Promo updated.';
            $this->errorMessage = '';
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function beginCheckout(): void
    {
        $this->step = 'checkout';
        $verified = app(OnlineCustomerVerificationService::class)->verifiedCustomer($this->restaurant);
        if ($verified) {
            $this->customerName = $verified['name'];
            $this->customerEmail = $verified['email'];
        }
    }

    public function sendOtp(): void
    {
        $this->validate([
            'customerName' => 'required|string|max:120',
            'customerEmail' => 'required|email|max:255',
        ]);

        try {
            app(OnlineCustomerVerificationService::class)->sendOtp(
                $this->restaurant,
                $this->customerEmail,
                $this->customerName,
            );
            $this->successMessage = 'Check your email for the verification code.';
            $this->errorMessage = '';
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function verifyOtp(): void
    {
        $this->validate([
            'customerEmail' => 'required|email',
            'otpCode' => 'required|string|size:6',
        ]);

        try {
            app(OnlineCustomerVerificationService::class)->verifyOtp(
                $this->restaurant,
                $this->customerEmail,
                $this->otpCode,
            );
            $this->successMessage = 'Email verified. You can place your order.';
            $this->errorMessage = '';
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function placeOrder(): void
    {
        try {
            $result = app(OnlineOrderPlacementService::class)->place(
                $this->restaurant,
                $this->idempotencyKey,
                $this->orderNotes !== '' ? $this->orderNotes : null,
            );

            $this->placedOrder = [
                'order_number' => $result['order']->order_number,
                'total' => (float) $result['order']->total,
                'estimated_ready_at' => $result['order']->estimated_ready_at?->toIso8601String(),
                'estimated_prep_minutes' => $result['order']->estimated_prep_minutes,
            ];

            if ($result['access_token'] !== '') {
                $this->trackingUrl = route('online.track', [
                    'restaurant' => $this->restaurant->slug,
                    'orderNumber' => $result['order']->order_number,
                    'token' => $result['access_token'],
                ]);
            }

            $this->step = 'confirmed';
            $this->successMessage = 'Order placed successfully.';
            $this->errorMessage = '';
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function addProduct(int $productId): void
    {
        $product = app(OnlineMenuService::class)->productForRestaurant($this->restaurant, $productId);

        if (! $product) {
            $this->errorMessage = 'This item is not available.';

            return;
        }

        $availableVariants = $product->variants->where('is_available', true);
        $availableAddons = $product->addons->where('is_available', true);
        $needsVariant = $product->has_variants && $availableVariants->isNotEmpty();
        $needsAddons = $availableAddons->isNotEmpty();

        if ($needsVariant || $needsAddons) {
            $this->customizeProductId = $productId;
            $this->selectedVariantId = $needsVariant
                ? ($product->variants->firstWhere('is_default', true)?->id ?? $availableVariants->first()?->id)
                : null;
            $this->selectedAddonIds = [];
            $this->customizeNotes = '';
            $this->showCustomizeModal = true;

            return;
        }

        $this->addToCart($productId, null, []);
    }

    public function toggleAddon(int $addonId): void
    {
        if (in_array($addonId, $this->selectedAddonIds, true)) {
            $this->selectedAddonIds = array_values(array_diff($this->selectedAddonIds, [$addonId]));
        } else {
            $this->selectedAddonIds[] = $addonId;
        }
    }

    public function confirmCustomize(): void
    {
        if (! $this->customizeProductId) {
            return;
        }

        $product = app(OnlineMenuService::class)->productForRestaurant($this->restaurant, $this->customizeProductId);

        if (! $product) {
            $this->errorMessage = 'This item is not available.';
            $this->closeCustomizeModal();

            return;
        }

        $availableVariants = $product->variants->where('is_available', true);

        if ($product->has_variants && $availableVariants->isNotEmpty() && ! $this->selectedVariantId) {
            $this->errorMessage = 'Choose a variant.';

            return;
        }

        $modifiers = $this->buildSelectedModifiers($product);
        $variantId = $product->has_variants ? $this->selectedVariantId : null;
        $notes = trim($this->customizeNotes) !== '' ? trim($this->customizeNotes) : null;

        $this->addToCart($this->customizeProductId, $variantId, $modifiers, $notes);
        $this->closeCustomizeModal();
    }

    public function cancelCustomize(): void
    {
        $this->closeCustomizeModal();
    }

    public function updateCartQuantity(string $lineKey, int $quantity): void
    {
        try {
            app(OnlineCartService::class)->updateQuantity($this->restaurant, $lineKey, $quantity);
            $this->errorMessage = '';
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function removeCartLine(string $lineKey): void
    {
        app(OnlineCartService::class)->removeLine($this->restaurant, $lineKey);
    }

    /**
     * @param  array<int, array{addon_id: int, name: string, price: float}>  $modifiers
     */
    private function addToCart(int $productId, ?int $variantId, array $modifiers, ?string $notes = null): void
    {
        try {
            app(OnlineCartService::class)->addItem($this->restaurant, [
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'quantity' => 1,
                'modifier_addon_ids' => collect($modifiers)->pluck('addon_id')->all(),
                'notes' => $notes,
            ]);
            $this->successMessage = 'Added to cart.';
            $this->errorMessage = '';
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    /**
     * @return array<int, array{addon_id: int, name: string, price: float}>
     */
    private function buildSelectedModifiers(Product $product): array
    {
        if ($this->selectedAddonIds === []) {
            return [];
        }

        return ProductAddon::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $this->selectedAddonIds)
            ->where('is_available', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (ProductAddon $addon) => [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'price' => (float) $addon->price,
            ])
            ->values()
            ->all();
    }

    private function closeCustomizeModal(): void
    {
        $this->showCustomizeModal = false;
        $this->customizeProductId = null;
        $this->selectedVariantId = null;
        $this->selectedAddonIds = [];
        $this->customizeNotes = '';
    }

    public function render(): View
    {
        $settings = OnlineOrderingSettings::forRestaurant($this->restaurant);
        $menuService = app(OnlineMenuService::class);
        $cartService = app(OnlineCartService::class);
        $verified = app(OnlineCustomerVerificationService::class)->verifiedCustomer($this->restaurant);

        $customizeProduct = $this->customizeProductId
            ? $menuService->productForRestaurant($this->restaurant, $this->customizeProductId)
            : null;

        return view('livewire.online.ordering-page', [
            'categories' => $menuService->categoriesWithProducts($this->restaurant),
            'cart' => $cartService->hydrate($this->restaurant),
            'pickupInstructions' => $settings->pickupInstructions(),
            'verified' => $verified,
            'restaurantName' => $this->restaurant->name,
            'themeColor' => $this->restaurant->themeColor(),
            'customizeProduct' => $customizeProduct,
        ])->layout('layouts.online', [
            'restaurantName' => $this->restaurant->name,
            'themeColor' => $this->restaurant->themeColor(),
            'title' => $this->restaurant->name,
        ]);
    }
}
