<?php

namespace App\Livewire\Online;

use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\OnlineOrderPlacementService;
use App\Support\OnlineOrderPresenter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.online')]
class TrackOrderPage extends Component
{
    public Restaurant $restaurant;

    public string $orderNumber;

    public ?string $token = null;

    public function mount(Restaurant $restaurant, string $orderNumber): void
    {
        $this->restaurant = $restaurant;
        $this->orderNumber = $orderNumber;
        $this->token = request()->query('token');
    }

    public function render(OnlineOrderPlacementService $placementService): View
    {
        $order = Order::query()
            ->where('restaurant_id', $this->restaurant->id)
            ->where('order_number', $this->orderNumber)
            ->where('source', OrderSource::Online)
            ->firstOrFail();

        if (! $placementService->customerCanView($order, $this->token)) {
            abort(403, 'You do not have access to this order.');
        }

        return view('livewire.online.track-order-page', [
            'order' => $order->load(['items', 'kots', 'customer']),
            'presentation' => OnlineOrderPresenter::toArray($order),
            'restaurantName' => $this->restaurant->name,
            'themeColor' => $this->restaurant->themeColor(),
        ])->layout('layouts.online', [
            'restaurantName' => $this->restaurant->name,
            'themeColor' => $this->restaurant->themeColor(),
            'title' => 'Track order',
        ]);
    }
}
