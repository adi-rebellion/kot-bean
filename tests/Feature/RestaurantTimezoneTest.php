<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\OrdersIndex;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\User;
use App\Support\Timezones;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class RestaurantTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_app_uses_restaurant_timezone(): void
    {
        $this->seed(PermissionSeeder::class);

        $restaurant = Restaurant::create([
            'name' => 'Timezone Café',
            'slug' => 'timezone-cafe',
            'timezone' => 'Asia/Dubai',
        ]);

        $role = Role::create([
            'restaurant_id' => $restaurant->id,
            'slug' => 'owner',
            'name' => 'Owner',
            'is_system' => true,
        ]);
        $role->givePermissionTo('dashboard.view');

        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
            'role_id' => $role->id,
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame('Asia/Dubai', config('app.timezone'));
    }

    public function test_settings_accepts_curated_timezone(): void
    {
        $this->assertTrue(Timezones::isAllowed('Asia/Kolkata'));
        $this->assertFalse(Timezones::isAllowed('Not/A_Zone'));
    }

    public function test_orders_page_shows_timestamps_in_restaurant_timezone_after_livewire_update(): void
    {
        $this->seed(PermissionSeeder::class);

        $restaurant = Restaurant::create([
            'name' => 'Kolkata Café',
            'slug' => 'kolkata-cafe',
            'timezone' => 'Asia/Kolkata',
        ]);

        $role = Role::create([
            'restaurant_id' => $restaurant->id,
            'slug' => 'owner',
            'name' => 'Owner',
            'is_system' => true,
        ]);
        $role->givePermissionTo('orders.view');

        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
            'role_id' => $role->id,
        ]);

        config(['app.timezone' => 'UTC']);
        config(['app.display_timezone' => 'UTC']);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'order_number' => 'ORD-TZ-001',
            'created_by' => $user->id,
            'type' => 'dine_in',
            'status' => OrderStatus::Completed,
            'total' => 100,
        ]);

        $order->created_at = Carbon::parse('2025-06-15 14:30:00', 'Asia/Kolkata');
        $order->save();

        Livewire::actingAs($user)
            ->test(OrdersIndex::class)
            ->set('dateFrom', '2025-06-15')
            ->set('dateTo', '2025-06-15')
            ->call('$refresh')
            ->assertSee('Jun 15, 2:30 PM');
    }
}
