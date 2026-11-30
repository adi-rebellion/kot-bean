<?php

namespace Tests\Feature;

use App\Enums\OrderSource;
use App\Enums\OrderType;
use App\Mail\OnlineOrderVerificationMail;
use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use App\Services\OnlineCartService;
use App\Services\OnlineCustomerVerificationService;
use App\Services\OnlineOrderPlacementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OnlineOrderingTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = Restaurant::create([
            'name' => 'Pickup Café',
            'slug' => 'pickup-cafe',
            'default_tax_rate' => 5,
            'settings' => [
                'online_ordering' => [
                    'enabled' => true,
                    'pickup_instructions' => 'Collect at the front counter.',
                    'max_pending_orders' => 10,
                    'kitchen_parallel_slots' => 2,
                    'prep_buffer_minutes' => 5,
                    'prep_round_minutes' => 5,
                    'payment_methods' => ['pay_at_counter' => true, 'online' => false],
                ],
            ],
        ]);

        $category = Category::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Coffee',
            'slug' => 'coffee',
        ]);

        $this->product = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'name' => 'Cappuccino',
            'slug' => 'cappuccino',
            'price' => 150,
            'preparation_time' => 4,
            'stock' => 20,
            'is_available' => true,
            'is_online_orderable' => true,
            'track_inventory' => true,
        ]);
    }

    public function test_menu_api_lists_online_products(): void
    {
        $response = $this->getJson('/order/'.$this->restaurant->slug.'/api/v1/menu');

        $response->assertOk()
            ->assertJsonPath('restaurant.slug', 'pickup-cafe')
            ->assertJsonPath('categories.0.products.0.name', 'Cappuccino');
    }

    public function test_customer_can_place_online_pickup_order_after_email_verification(): void
    {
        Mail::fake();

        $verification = app(OnlineCustomerVerificationService::class);
        $verification->sendOtp($this->restaurant, 'guest@example.com', 'Guest User');

        Mail::assertSent(OnlineOrderVerificationMail::class);

        $cacheKey = sprintf('online_otp:%d:%s', $this->restaurant->id, 'guest@example.com');
        $payload = Cache::get($cacheKey);
        $this->assertNotNull($payload);

        $code = null;
        Mail::sent(OnlineOrderVerificationMail::class, function (OnlineOrderVerificationMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $this->assertNotNull($code);

        $verification->verifyOtp($this->restaurant, 'guest@example.com', $code);

        app(OnlineCartService::class)->addItem($this->restaurant, [
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);

        $result = app(OnlineOrderPlacementService::class)->place(
            $this->restaurant,
            'test-idempotency-key',
            'Extra hot please',
        );

        $order = $result['order'];

        $this->assertSame(OrderType::Takeaway, $order->type);
        $this->assertSame(OrderSource::Online, $order->source);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->kots);
        $this->assertNotNull($order->estimated_ready_at);
        $this->assertNotNull($order->customer_access_token);
        $this->assertSame(20, $this->product->fresh()->stock, 'Stock is not deducted until payment at pickup.');

        $this->getJson('/order/'.$this->restaurant->slug.'/api/v1/orders/'.$order->order_number.'?token='.$result['access_token'])
            ->assertOk()
            ->assertJsonPath('order_number', $order->order_number)
            ->assertJsonPath('status', 'placed');
    }

    public function test_idempotent_placement_returns_same_order(): void
    {
        Mail::fake();

        $verification = app(OnlineCustomerVerificationService::class);
        $verification->sendOtp($this->restaurant, 'repeat@example.com', 'Repeat Guest');
        $cacheKey = sprintf('online_otp:%d:%s', $this->restaurant->id, 'repeat@example.com');
        $code = null;
        Mail::sent(OnlineOrderVerificationMail::class, function (OnlineOrderVerificationMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $verification->verifyOtp($this->restaurant, 'repeat@example.com', (string) $code);

        app(OnlineCartService::class)->addItem($this->restaurant, [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ]);

        $first = app(OnlineOrderPlacementService::class)->place($this->restaurant, 'same-key', null);
        app(OnlineCartService::class)->addItem($this->restaurant, [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ]);
        $second = app(OnlineOrderPlacementService::class)->place($this->restaurant, 'same-key', null);

        $this->assertSame($first['order']->id, $second['order']->id);
    }
}
