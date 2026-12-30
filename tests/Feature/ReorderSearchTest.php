<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_order_can_be_reordered(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['is_open' => true]);
        $menu = MenuItem::factory()->for($restaurant)->create([
            'name' => 'Nasi Reorder',
            'price' => 15000,
            'is_available' => true,
        ]);
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-REORDER',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'completed',
            'payment_status' => 'paid',
            'subtotal' => 30000,
            'total' => 30000,
        ]);
        $order->items()->create([
            'menu_item_id' => $menu->id,
            'item_name' => $menu->name,
            'unit_price' => 15000,
            'quantity' => 2,
            'line_total' => 30000,
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.reorder', $order->order_number))
            ->assertRedirect(route('cart.index'));

        $cart = Cart::query()->where('user_id', $buyer->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'menu_item_id' => $menu->id,
            'quantity' => 2,
        ]);
    }

    public function test_restaurant_search_supports_price_and_open_filters(): void
    {
        $openCheap = Restaurant::factory()->create(['name' => 'Murah Buka', 'is_open' => true]);
        MenuItem::factory()->for($openCheap)->create(['price' => 10000, 'is_available' => true]);
        $closedExpensive = Restaurant::factory()->create(['name' => 'Mahal Tutup', 'is_open' => false]);
        MenuItem::factory()->for($closedExpensive)->create(['price' => 50000, 'is_available' => true]);

        $this->get(route('restaurants.index', [
            'min_price' => 5000,
            'max_price' => 15000,
            'open_only' => 1,
            'sort' => 'price_low',
        ]))->assertOk()
            ->assertSee('Murah Buka')
            ->assertDontSee('Mahal Tutup');
    }
}
