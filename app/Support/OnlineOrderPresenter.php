<?php

namespace App\Support;

use App\Enums\KotStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Order;

class OnlineOrderPresenter
{
    /** @return array<string, mixed> */
    public static function toArray(Order $order, bool $includeToken = false): array
    {
        $order->loadMissing(['items', 'customer', 'kots']);

        if ($order->source !== OrderSource::Online) {
            abort(404);
        }

        $kot = $order->kots->sortByDesc('id')->first();
        $customerStatus = self::customerStatus($order, $kot?->status);

        return [
            'order_number' => $order->order_number,
            'status' => $customerStatus['key'],
            'status_label' => $customerStatus['label'],
            'payment' => 'pay_at_counter',
            'total' => (float) $order->total,
            'subtotal' => (float) $order->subtotal,
            'tax_amount' => (float) $order->tax_amount,
            'discount_amount' => (float) $order->discount_amount,
            'estimated_prep_minutes' => $order->estimated_prep_minutes,
            'estimated_ready_at' => $order->estimated_ready_at?->toIso8601String(),
            'placed_at' => ($order->confirmed_at ?? $order->created_at)?->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_name,
                'quantity' => $item->quantity,
                'notes' => $item->notes,
                'total' => (float) $item->total,
            ])->values()->all(),
            'timeline' => self::timeline($order, $kot),
            'pickup_instructions' => OnlineOrderingSettings::forRestaurant($order->restaurant)->pickupInstructions(),
            'tracking_url' => $includeToken ? null : null,
        ];
    }

    /** @return array{key: string, label: string} */
    public static function customerStatus(Order $order, ?KotStatus $kotStatus): array
    {
        if ($order->status === OrderStatus::Cancelled) {
            return ['key' => 'cancelled', 'label' => 'Cancelled'];
        }

        if ($order->status === OrderStatus::Completed) {
            return ['key' => 'completed', 'label' => 'Completed'];
        }

        if (in_array($order->status, [OrderStatus::Paid, OrderStatus::PaymentPending], true) && $kotStatus === KotStatus::Served) {
            return ['key' => 'awaiting_payment', 'label' => 'Ready — pay at counter'];
        }

        return match ($kotStatus) {
            KotStatus::Pending => ['key' => 'placed', 'label' => 'Order placed'],
            KotStatus::Accepted => ['key' => 'accepted', 'label' => 'Accepted'],
            KotStatus::Preparing => ['key' => 'preparing', 'label' => 'Preparing'],
            KotStatus::Ready => ['key' => 'ready_for_pickup', 'label' => 'Ready for pickup'],
            KotStatus::Served => ['key' => 'ready_for_pickup', 'label' => 'Ready for pickup'],
            default => ['key' => 'placed', 'label' => 'Order placed'],
        };
    }

    /** @return list<array{status: string, label: string, at: ?string}> */
    public static function timeline(Order $order, $kot): array
    {
        $events = [
            [
                'status' => 'placed',
                'label' => 'Order placed',
                'at' => ($order->confirmed_at ?? $order->created_at)?->toIso8601String(),
            ],
        ];

        if ($kot) {
            foreach ([
                ['accepted', 'Accepted', $kot->accepted_at],
                ['preparing', 'Preparing', $kot->preparing_at],
                ['ready_for_pickup', 'Ready for pickup', $kot->ready_at],
            ] as [$key, $label, $at]) {
                if ($at) {
                    $events[] = ['status' => $key, 'label' => $label, 'at' => $at->toIso8601String()];
                }
            }
        }

        if ($order->status === OrderStatus::Completed) {
            $events[] = [
                'status' => 'completed',
                'label' => 'Picked up',
                'at' => $order->completed_at?->toIso8601String(),
            ];
        }

        if ($order->status === OrderStatus::Cancelled) {
            $events[] = [
                'status' => 'cancelled',
                'label' => 'Cancelled',
                'at' => $order->cancelled_at?->toIso8601String(),
            ];
        }

        return $events;
    }
}
