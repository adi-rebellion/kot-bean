<?php

namespace App\Support;

use App\Models\Restaurant;
use Carbon\Carbon;

class OnlineOrderingSettings
{
    /** @param  array<string, mixed>  $raw */
    public function __construct(private readonly array $raw) {}

    public static function forRestaurant(Restaurant $restaurant): self
    {
        /** @var array<string, mixed> $online */
        $online = $restaurant->settings['online_ordering'] ?? [];

        return new self($online);
    }

    public function enabled(): bool
    {
        return (bool) ($this->raw['enabled'] ?? false);
    }

    public function pickupInstructions(): string
    {
        return (string) ($this->raw['pickup_instructions'] ?? 'Pick up your order at the counter when it is ready.');
    }

    public function maxPendingOrders(): int
    {
        return max(1, (int) ($this->raw['max_pending_orders'] ?? 50));
    }

    public function kitchenParallelSlots(): int
    {
        return max(1, (int) ($this->raw['kitchen_parallel_slots'] ?? 3));
    }

    public function prepBufferMinutes(): int
    {
        return max(0, (int) ($this->raw['prep_buffer_minutes'] ?? 5));
    }

    public function prepRoundMinutes(): int
    {
        $round = (int) ($this->raw['prep_round_minutes'] ?? 5);

        return max(1, $round);
    }

    public function payAtCounterEnabled(): bool
    {
        return (bool) ($this->raw['payment_methods']['pay_at_counter'] ?? true);
    }

    /**
     * @return array<string, array{0: string, 1: string}|null>
     */
    public function hours(): array
    {
        /** @var array<string, array{0: string, 1: string}|null> $hours */
        $hours = $this->raw['hours'] ?? [];

        return $hours;
    }

    public function isOpenNow(Restaurant $restaurant): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $configured = $this->hours();
        if ($configured === []) {
            return true;
        }

        $now = Carbon::now($restaurant->resolvedTimezone());
        $dayKey = strtolower($now->format('D'));
        $window = $configured[$dayKey] ?? $configured[$now->englishDayOfWeek] ?? null;

        if ($window === null || ! is_array($window) || count($window) < 2) {
            return false;
        }

        [$open, $close] = $window;
        $openAt = $now->copy()->setTimeFromTimeString($open);
        $closeAt = $now->copy()->setTimeFromTimeString($close);

        return $now->betweenIncluded($openAt, $closeAt);
    }

    /** @return array<string, mixed> */
    public function toSettingsArray(): array
    {
        return [
            'enabled' => $this->enabled(),
            'pickup_instructions' => $this->pickupInstructions(),
            'max_pending_orders' => $this->maxPendingOrders(),
            'kitchen_parallel_slots' => $this->kitchenParallelSlots(),
            'prep_buffer_minutes' => $this->prepBufferMinutes(),
            'prep_round_minutes' => $this->prepRoundMinutes(),
            'payment_methods' => [
                'pay_at_counter' => $this->payAtCounterEnabled(),
                'online' => false,
            ],
            'hours' => $this->hours(),
        ];
    }

    /** @param  array<string, mixed>  $input */
    public static function mergeFromInput(array $input, ?array $existing = null): array
    {
        $base = $existing ?? [];

        $base['enabled'] = (bool) ($input['enabled'] ?? $base['enabled'] ?? false);
        $base['pickup_instructions'] = (string) ($input['pickup_instructions'] ?? $base['pickup_instructions'] ?? '');
        $base['max_pending_orders'] = (int) ($input['max_pending_orders'] ?? $base['max_pending_orders'] ?? 50);
        $base['kitchen_parallel_slots'] = (int) ($input['kitchen_parallel_slots'] ?? $base['kitchen_parallel_slots'] ?? 3);
        $base['prep_buffer_minutes'] = (int) ($input['prep_buffer_minutes'] ?? $base['prep_buffer_minutes'] ?? 5);
        $base['prep_round_minutes'] = (int) ($input['prep_round_minutes'] ?? $base['prep_round_minutes'] ?? 5);
        $base['payment_methods'] = [
            'pay_at_counter' => (bool) ($input['pay_at_counter'] ?? $base['payment_methods']['pay_at_counter'] ?? true),
            'online' => false,
        ];

        if (isset($input['hours']) && is_array($input['hours'])) {
            $base['hours'] = $input['hours'];
        }

        return $base;
    }
}
