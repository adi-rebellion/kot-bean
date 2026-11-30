<?php

namespace App\Services;

use App\Enums\KotStatus;
use App\Models\Kot;
use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Support\OnlineOrderingSettings;
use Carbon\Carbon;

class PreparationTimeEstimator
{
    /**
     * @param  list<array{product: Product, quantity: int}>  $incomingLines
     * @return array{minutes: int, ready_at: Carbon}
     */
    public function estimate(Restaurant $restaurant, array $incomingLines): array
    {
        $settings = OnlineOrderingSettings::forRestaurant($restaurant);
        $capacity = $settings->kitchenParallelSlots();
        $buffer = $settings->prepBufferMinutes();
        $round = $settings->prepRoundMinutes();

        $tasks = $this->activeQueueTasks($restaurant);

        foreach ($incomingLines as $line) {
            $duration = max(1, (int) ($line['product']->preparation_time ?? 5));
            for ($i = 0; $i < (int) $line['quantity']; $i++) {
                $tasks[] = $duration;
            }
        }

        $minutes = $this->simulateParallelFinish($tasks, $capacity);
        $minutes += $buffer;
        $minutes = (int) (ceil($minutes / $round) * $round);

        $readyAt = Carbon::now($restaurant->resolvedTimezone())->addMinutes($minutes);

        return [
            'minutes' => $minutes,
            'ready_at' => $readyAt,
        ];
    }

    public function attachToOrder(Order $order, Restaurant $restaurant, array $incomingLines): Order
    {
        $estimate = $this->estimate($restaurant, $incomingLines);

        $order->update([
            'estimated_prep_minutes' => $estimate['minutes'],
            'estimated_ready_at' => $estimate['ready_at'],
        ]);

        return $order->fresh();
    }

    /** @return list<int> */
    private function activeQueueTasks(Restaurant $restaurant): array
    {
        $kots = Kot::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereIn('status', [
                KotStatus::Pending,
                KotStatus::Accepted,
                KotStatus::Preparing,
            ])
            ->with(['items.orderItem.product'])
            ->orderBy('created_at')
            ->get();

        $tasks = [];

        foreach ($kots as $kot) {
            foreach ($kot->items as $item) {
                $product = $item->orderItem?->product;
                $duration = max(1, (int) ($product?->preparation_time ?? 5));
                for ($i = 0; $i < (int) $item->quantity; $i++) {
                    $tasks[] = $duration;
                }
            }
        }

        return $tasks;
    }

    /**
     * @param  list<int>  $durations
     */
    private function simulateParallelFinish(array $durations, int $capacity): int
    {
        if ($durations === []) {
            return 0;
        }

        /** @var list<int> $slots */
        $slots = array_fill(0, $capacity, 0);

        foreach ($durations as $duration) {
            $index = array_keys($slots, min($slots))[0];
            $slots[$index] += $duration;
        }

        return (int) max($slots);
    }
}
