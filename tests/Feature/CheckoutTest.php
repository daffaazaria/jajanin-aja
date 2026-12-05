<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_review_their_cart_before_checkout(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['name' => 'Warung Contoh']);
        $menuItem = MenuItem::factory()->for($restaurant)->create([
            'name' => 'Nasi Ayam',
            'price' => 18000,
        ]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 2,
        ]);

        $this->actingAs($buyer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Warung Contoh')
            ->assertSee('Nasi Ayam')
            ->assertSee('Rp36.000')
            ->assertSee('Pembayaran online belum aktif.');
    }

    public function test_checkout_creates_order_snapshots_and_clears_the_cart(): void
    {
        $buyer = User::factory()->create([
            'name' => 'Pembeli Contoh',
            'email' => 'buyer@example.com',
            'role' => 'buyer',
        ]);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create([
            'name' => 'Nasi Ayam',
            'price' => 15000,
        ]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 2,
        ]);

        $menuItem->update([
            'name' => 'Nasi Ayam Spesial',
            'price' => 17500,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['total' => 1])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('awaiting_payment', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('35000.00', $order->total);
        $this->assertSame('Pembeli Contoh', $order->buyer_name);
        $this->assertSame('buyer@example.com', $order->buyer_email);

        $orderItem = $order->items()->firstOrFail();
        $this->assertSame('Nasi Ayam Spesial', $orderItem->item_name);
        $this->assertSame('17500.00', $orderItem->unit_price);
        $this->assertSame(2, $orderItem->quantity);
        $this->assertSame('35000.00', $orderItem->line_total);

        $this->assertDatabaseMissing('carts', ['id' => $cart->id]);
        $this->assertDatabaseCount('cart_items', 0);

        $this->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Nasi Ayam Spesial');
    }

    public function test_checkout_does_not_create_an_order_if_a_menu_is_no_longer_available(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create();
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cartItem = $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);
        $menuItem->update(['is_available' => false]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
    }

    public function test_checkout_requires_a_non_empty_cart_and_buyer_account(): void
    {
        $this->get(route('checkout.show'))
            ->assertRedirect(route('login'));

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)
            ->get(route('checkout.show'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->post(route('checkout.store'))
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_buyer_cannot_view_another_buyers_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-01TESTORDER',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'subtotal' => 10000,
            'total' => 10000,
        ]);

        $this->actingAs($otherBuyer)
            ->get(route('orders.show', $order->order_number))
            ->assertNotFound();
    }
}
