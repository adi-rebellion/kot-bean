<?php

namespace App\Http\Controllers\Online;

use App\Enums\OrderSource;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Online\Concerns\ResolvesOnlineRestaurant;
use App\Models\Order;
use App\Services\OnlineOrderPlacementService;
use App\Support\OnlineOrderPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OnlineOrderController extends Controller
{
    use ResolvesOnlineRestaurant;

    public function __construct(private readonly OnlineOrderPlacementService $placementService) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'idempotency_key' => 'nullable|string|max:64',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $result = $this->placementService->place(
                $this->restaurant($request),
                $data['idempotency_key'] ?? $request->header('Idempotency-Key'),
                $data['notes'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $order = $result['order'];
        $trackingUrl = $result['access_token'] !== ''
            ? route('online.track', [
                'restaurant' => $this->restaurant($request)->slug,
                'order' => $order->order_number,
                'token' => $result['access_token'],
            ])
            : route('online.track', [
                'restaurant' => $this->restaurant($request)->slug,
                'order' => $order->order_number,
            ]);

        $payload = OnlineOrderPresenter::toArray($order);
        $payload['tracking_url'] = $trackingUrl;

        if ($result['access_token'] !== '') {
            $payload['access_token'] = $result['access_token'];
        }

        return response()->json($payload, 201);
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $restaurant = $this->restaurant($request);

        $order = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('order_number', $orderNumber)
            ->where('source', OrderSource::Online)
            ->firstOrFail();

        $token = $request->query('token', $request->header('X-Order-Token'));

        if (! $this->placementService->customerCanView($order, is_string($token) ? $token : null)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        return response()->json(OnlineOrderPresenter::toArray($order));
    }
}
