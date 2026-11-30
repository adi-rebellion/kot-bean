<?php

namespace App\Services;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Restaurant;
use App\Support\OnlineOrderingSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OnlineOrderPlacementService
{
    public function __construct(
        private readonly OnlineCartService $cartService,
        private readonly OnlineCustomerVerificationService $verificationService,
        private readonly OnlineSystemUserService $systemUserService,
        private readonly OrderService $orderService,
        private readonly PromotionService $promotionService,
        private readonly PreparationTimeEstimator $preparationTimeEstimator,
        private readonly CustomerService $customerService,
    ) {}

    /**
     * @return array{order: Order, access_token: string}
     */
    public function place(
        Restaurant $restaurant,
        ?string $idempotencyKey,
        ?string $notes = null,
    ): array {
        $settings = OnlineOrderingSettings::forRestaurant($restaurant);

        if (! $settings->payAtCounterEnabled()) {
            throw new InvalidArgumentException('Online pickup is not accepting orders right now.');
        }

        $idempotencyKey = $idempotencyKey !== null ? trim($idempotencyKey) : null;
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = Order::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return [
                    'order' => $existing->load(['items', 'kots', 'customer']),
                    'access_token' => '',
                ];
            }
        } else {
            $idempotencyKey = (string) Str::uuid();
        }

        $verified = $this->verificationService->requireVerified($restaurant);

        $cart = $this->cartService->get($restaurant);
        if ($cart['items'] === []) {
            throw new InvalidArgumentException('Your cart is empty.');
        }

        $this->assertPendingCapacity($restaurant, $settings);

        $resolvedLines = $this->cartService->resolveCartLines($restaurant, $cart['items']);
        $systemUser = $this->systemUserService->userFor($restaurant);

        $plainAccessToken = Str::random(40);

        return DB::transaction(function () use (
            $restaurant,
            $verified,
            $resolvedLines,
            $systemUser,
            $cart,
            $idempotencyKey,
            $notes,
            $plainAccessToken,
        ) {
            /** @var Customer $customer */
            $customer = $this->customerService->findOrCreateByEmail(
                $restaurant->id,
                $verified['name'],
                $verified['email'],
            );

            $order = $this->orderService->createDraft([
                'type' => OrderType::Takeaway,
                'customer_id' => $customer->id,
                'notes' => $this->composeOrderNotes($notes),
            ], $systemUser);

            $order->update([
                'source' => OrderSource::Online,
                'idempotency_key' => $idempotencyKey,
                'customer_access_token' => hash('sha256', $plainAccessToken),
            ]);

            foreach ($resolvedLines as $line) {
                $this->orderService->addItem(
                    $order,
                    $line['product'],
                    $line['quantity'],
                    $line['variant'],
                    $line['notes'],
                    $line['modifiers'],
                );
            }

            $order = $order->fresh(['items']);

            $this->promotionService->syncAutoApply($order, $customer);

            if (! empty($cart['promo_code'])) {
                $promotion = $this->promotionService->findByCode($restaurant->id, $cart['promo_code']);

                if ($promotion) {
                    $this->promotionService->applyToOrder($order, $promotion, $customer);
                }
            }

            $incoming = collect($resolvedLines)
                ->map(fn (array $line): array => [
                    'product' => $line['product'],
                    'quantity' => $line['quantity'],
                ])
                ->all();

            $estimate = $this->preparationTimeEstimator->estimate($restaurant, $incoming);

            $order = $this->orderService->confirm($order->fresh(['items']));
            $kot = $this->orderService->sendToKitchen($order, $systemUser);

            $order->update([
                'estimated_prep_minutes' => $estimate['minutes'],
                'estimated_ready_at' => $estimate['ready_at'],
            ]);

            $kotNotes = trim(($kot->notes ?? '')."\n[ONLINE PICKUP] ".$customer->name.' · '.$customer->email);
            $kot->update(['notes' => $kotNotes]);

            $this->cartService->clear($restaurant);
            $this->verificationService->clearSession($restaurant);

            return [
                'order' => $order->fresh(['items', 'kots', 'customer']),
                'access_token' => $plainAccessToken,
            ];
        });
    }

    public function customerCanView(Order $order, ?string $plainAccessToken): bool
    {
        if ($order->source !== OrderSource::Online) {
            return false;
        }

        if ($plainAccessToken !== null
            && $plainAccessToken !== ''
            && $order->customer_access_token !== null
            && hash_equals($order->customer_access_token, hash('sha256', $plainAccessToken))) {
            return true;
        }

        $restaurant = $order->restaurant;
        $verified = $this->verificationService->verifiedCustomer($restaurant);

        if ($verified === null) {
            return false;
        }

        $order->loadMissing('customer');

        return $order->customer?->email !== null
            && strcasecmp($order->customer->email, $verified['email']) === 0;
    }

    private function composeOrderNotes(?string $customerNotes): ?string
    {
        $prefix = '[ONLINE PICKUP] Pay at counter when you collect.';
        $customerNotes = $customerNotes !== null ? trim($customerNotes) : '';

        if ($customerNotes === '') {
            return $prefix;
        }

        return $prefix."\n".$customerNotes;
    }

    private function assertPendingCapacity(Restaurant $restaurant, OnlineOrderingSettings $settings): void
    {
        $pending = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('source', OrderSource::Online)
            ->whereNotIn('status', [
                OrderStatus::Completed,
                OrderStatus::Cancelled,
            ])
            ->count();

        if ($pending >= $settings->maxPendingOrders()) {
            throw new InvalidArgumentException('The kitchen is at capacity. Please try again shortly.');
        }
    }
}
