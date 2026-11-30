<?php

namespace App\Livewire;

use App\Enums\KotStatus;
use App\Enums\OrderSource;
use App\Models\Kot;
use App\Services\KotService;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.kitchen')]
#[Title('Kitchen Display')]
class KitchenDisplay extends Component
{
    /** @var Collection<int, Kot> */
    public Collection $kots;

    /** @var array<int, int> */
    public array $knownPendingKotIds = [];

    public function mount(): void
    {
        $this->kots = collect();
        $this->refreshKots();
    }

    public function refreshKots(): void
    {
        $previousPendingIds = $this->knownPendingKotIds;

        $this->kots = app(KotService::class)
            ->getActiveKots(auth()->user()->restaurant)
            ->load(['items', 'table', 'order']);

        $pendingIds = $this->kots
            ->where('status', KotStatus::Pending)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($previousPendingIds !== []) {
            $newIds = array_values(array_diff($pendingIds, $previousPendingIds));

            if ($newIds !== []) {
                $count = count($newIds);
                $this->dispatch('kitchen-new-order', count: $count);
                $this->js("window.kotbeanPlayKitchenAlert?.({$count})");
            }
        }

        $this->knownPendingKotIds = $pendingIds;
    }

    public function advanceStatus(int $kotId): void
    {
        $kot = Kot::findOrFail($kotId);

        $nextStatus = match ($kot->status) {
            KotStatus::Pending, KotStatus::Accepted => KotStatus::Preparing,
            KotStatus::Preparing => KotStatus::Ready,
            KotStatus::Ready => KotStatus::Served,
            default => null,
        };

        if ($nextStatus === null) {
            return;
        }

        app(KotService::class)->updateStatus($kot, $nextStatus);
        $this->refreshKots();
    }

    public function rejectKot(int $kotId): void
    {
        $kot = Kot::with('order')->findOrFail($kotId);

        if ($kot->order?->source !== OrderSource::Online) {
            return;
        }

        if (! in_array($kot->status, [KotStatus::Pending, KotStatus::Accepted, KotStatus::Preparing], true)) {
            return;
        }

        try {
            app(OrderService::class)->cancel(
                $kot->order,
                auth()->user(),
                'Rejected from kitchen (online pickup)',
            );
        } catch (InvalidArgumentException) {
            return;
        }

        $this->refreshKots();
    }

    public function render(): View
    {
        $newTickets = $this->kots->where('status', KotStatus::Pending);
        $cookingTickets = $this->kots->whereIn('status', [KotStatus::Accepted, KotStatus::Preparing]);
        $readyTickets = $this->kots->where('status', KotStatus::Ready);

        return view('livewire.kitchen-display', [
            'newTickets' => $newTickets,
            'cookingTickets' => $cookingTickets,
            'readyTickets' => $readyTickets,
        ]);
    }
}
