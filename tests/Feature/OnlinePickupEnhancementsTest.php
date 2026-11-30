<?php

namespace Tests\Feature;

use App\Enums\KotStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Livewire\KitchenDisplay;
use App\Livewire\PosPage;
use App\Models\Category;
use App\Models\Kot;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductVariant;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\User;
use App\Services\OnlineCartService;
use App\Services\OnlineCustomerVerificationService;
use App\Services\OnlineOrderPlacementService;
use App\Services\OnlineSystemUserService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OnlinePickupEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $kitchenUser;

    private User $cashierUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->restaurant = Restaurant::create([
            'name' => 'Enhancement Café',
            'slug' => 'enhancement-cafe',
            'settings' => [
                'online_ordering' => [
                    'enabled' => true,
                    'max_pending_orders' => 10,
                    'kitchen_parallel_slots' => 2,
                ],
            ],
        ]);

        $kitchenRole = Role::create([
            'restaurant_id' => $this->restaurant->id,
            'slug' => 'kitchen',
            'name' => 'Kitchen',
            'is_system' => true,
        ]);

        $cashierRole = Role::create([
            'restaurant_id' => $this->restaurant->id,
            'slug' => 'cashier',
            'name' => 'Cashier',
            'is_system' => true,
        ]);

        $kitchenRole->givePermissionTo('kitchen.access');
        $kitchenRole->givePermissionTo('orders.view');

        $cashierRole->givePermissionTo('pos.access');
        $cashierRole->givePermissionTo('payments.process');

        $this->kitchenUser = User::factory()->create([
            'restaurant_id' => $this->restaurant->id,
            'role_id' => $kitchenRole->id,
        ]);

        $this->cashierUser = User::factory()->create([
            'restaurant_id' => $this->restaurant->id,
            'role_id' => $cashierRole->id,
        ]);
    }

    public function test_online_cart_accepts_variant_and_addons(): void
    {
        $category = Category::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Drinks',
            'slug' => 'drinks',
        ]);

        $product = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'name' => 'Latte',
            'slug' => 'latte',
            'price' => 100,
            'has_variants' => true,
            'is_available' => true,
            'is_online_orderable' => true,
            'track_inventory' => false,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Large',
            'price' => 150,
            'is_default' => true,
            'is_available' => true,
        ]);

        ProductAddon::create([
            'product_id' => $product->id,
            'name' => 'Oat milk',
            'price' => 30,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $addon = ProductAddon::query()->where('product_id', $product->id)->firstOrFail();

        $cart = app(OnlineCartService::class)->addItem($this->restaurant, [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'modifier_addon_ids' => [$addon->id],
            'quantity' => 1,
        ]);

        $this->assertCount(1, $cart['items']);
        $this->assertSame('Large', $cart['items'][0]['variant_name']);
        $this->assertNotEmpty($cart['items'][0]['modifiers']);
    }

    public function test_kitchen_can_reject_online_pickup_kot(): void
    {
        $systemUser = app(OnlineSystemUserService::class)->userFor($this->restaurant);

        $order = Order::withoutGlobalScopes()->create([
            'restaurant_id' => $this->restaurant->id,
            'order_number' => 'ORD-TEST-001',
            'type' => OrderType::Takeaway,
            'source' => OrderSource::Online,
            'status' => OrderStatus::KotCreated,
            'created_by' => $systemUser->id,
            'total' => 200,
        ]);

        $kot = Kot::withoutGlobalScopes()->create([
            'restaurant_id' => $this->restaurant->id,
            'order_id' => $order->id,
            'kot_number' => 'KOT-TEST-001',
            'status' => KotStatus::Pending,
            'created_by' => $systemUser->id,
        ]);

        $this->actingAs($this->kitchenUser);

        Livewire::test(KitchenDisplay::class)
            ->call('rejectKot', $kot->id);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(KotStatus::Cancelled, $kot->fresh()->status);
    }

    public function test_pos_can_load_online_order_for_payment(): void
    {
        $verification = app(OnlineCustomerVerificationService::class);
        $verification->markSessionVerified($this->restaurant, 'pickup@example.com', 'Pickup Guest');

        $category = Category::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Food',
            'slug' => 'food',
        ]);

        $product = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'name' => 'Sandwich',
            'slug' => 'sandwich',
            'price' => 120,
            'is_available' => true,
            'is_online_orderable' => true,
            'track_inventory' => false,
        ]);

        app(OnlineCartService::class)->addItem($this->restaurant, [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $placed = app(OnlineOrderPlacementService::class)->place($this->restaurant, 'pos-load-key', null);
        $orderNumber = $placed['order']->order_number;

        $this->actingAs($this->cashierUser);

        Livewire::test(PosPage::class)
            ->set('pickupOrderNumber', $orderNumber)
            ->call('loadPickupOrderForPayment')
            ->assertSet('showPaymentModal', true)
            ->assertSet('orderId', $placed['order']->id);
    }
}
