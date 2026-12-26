<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_add_a_menu_item_to_their_cart(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create(['price' => 15000]);

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $menuItem), ['quantity' => 2])
            ->assertSessionHas('status', 'Menu berhasil ditambahkan ke keranjang.');
        $this->post(route('cart.items.store', $menuItem), ['quantity' => 2])
            ->assertSessionHas('status', 'Menu berhasil ditambahkan ke keranjang.');

        $cart = Cart::query()->where('user_id', $buyer->id)->firstOrFail();

        $this->assertSame($restaurant->id, $cart->restaurant_id);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'menu_item_id' => $menuItem->id,
            'quantity' => 4,
        ]);

        $this->actingAs($buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp60.000')
            ->assertSee('Pembayaran dilanjutkan di halaman checkout.')
            ->assertSee('Lanjut ke checkout');
    }

    public function test_buyer_cannot_mix_items_from_different_restaurants(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $firstMenu = MenuItem::factory()
            ->for(Restaurant::factory())
            ->create();
        $secondMenu = MenuItem::factory()
            ->for(Restaurant::factory())
            ->create();

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $firstMenu), ['quantity' => 1]);

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $secondMenu), ['quantity' => 1])
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'menu_item_id' => $firstMenu->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseMissing('cart_items', [
            'menu_item_id' => $secondMenu->id,
        ]);
    }

    public function test_only_authenticated_buyers_can_access_their_cart(): void
    {
        $this->get(route('cart.index'))
            ->assertRedirect(route('login'));

        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)
            ->get(route('cart.index'))
            ->assertForbidden();
    }

    public function test_buyer_can_update_and_remove_their_cart_item(): void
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

        $this->actingAs($buyer)
            ->patch(route('cart.items.update', $cartItem), ['quantity' => 3])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItem->id,
            'quantity' => 3,
        ]);

        $this->delete(route('cart.items.destroy', $cartItem))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseMissing('carts', ['id' => $cart->id]);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_buyer_cannot_modify_another_buyers_cart_item(): void
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create();
        $cart = Cart::query()->create([
            'user_id' => $owner->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cartItem = $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($otherBuyer)
            ->delete(route('cart.items.destroy', $cartItem))
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
    }

    public function test_unavailable_menu_and_closed_restaurant_cannot_be_added(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $unavailableMenu = MenuItem::factory()->create(['is_available' => false]);
        $closedRestaurant = Restaurant::factory()->create(['is_open' => false]);
        $menuAtClosedRestaurant = MenuItem::factory()
            ->for($closedRestaurant)
            ->create();

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $unavailableMenu), ['quantity' => 1])
            ->assertSessionHasErrors('cart');

        $this->post(route('cart.items.store', $menuAtClosedRestaurant), ['quantity' => 1])
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('cart_items', 0);
    }
}
