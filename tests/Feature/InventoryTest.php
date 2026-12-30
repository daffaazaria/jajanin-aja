<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\MenuItem;
use App\Models\MenuItemOption;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_limits_cart_quantity_and_checkout_decrements_stock(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['is_open' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create([
            'stock' => 3,
            'price' => 15000,
        ]);

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $menuItem), ['quantity' => 2])
            ->assertSessionHas('status');

        $this->post(route('cart.items.store', $menuItem), ['quantity' => 2])
            ->assertSessionHasErrors('cart');

        $this->post(route('checkout.store'))
            ->assertRedirect();

        $this->assertSame(1, $menuItem->fresh()->stock);
        $this->assertSame('awaiting_payment', Order::query()->firstOrFail()->status);
    }

    public function test_buyer_can_add_variant_and_addon_options_to_cart(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['is_open' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create(['stock' => null]);
        $variant = MenuItemOption::query()->create([
            'menu_item_id' => $menuItem->id,
            'type' => 'variant',
            'group_name' => 'Level pedas',
            'name' => 'Pedas',
            'price_adjustment' => 2000,
            'is_available' => true,
        ]);
        $addon = MenuItemOption::query()->create([
            'menu_item_id' => $menuItem->id,
            'type' => 'addon',
            'name' => 'Extra telur',
            'price_adjustment' => 3000,
            'is_available' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('cart.items.store', $menuItem), [
                'quantity' => 1,
                'option_ids' => [$variant->id, $addon->id],
            ])
            ->assertSessionHas('status');

        $cartItem = Cart::query()->where('user_id', $buyer->id)->firstOrFail()->items()->firstOrFail();
        $this->assertSame([$variant->id, $addon->id], collect($cartItem->options)->pluck('id')->all());
        $this->assertSame(5000.0, collect($cartItem->options)->sum('price_adjustment'));
    }

    public function test_seller_can_create_menu_variant_and_addon(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create(['is_active' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create();
        $seller->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($seller)
            ->withSession(['two_factor_passed' => true])
            ->post(route('seller.menu-options.store', $menuItem), [
                'type' => 'variant',
                'group_name' => 'Level pedas',
                'name' => 'Tidak pedas',
                'price_adjustment' => 0,
                'is_available' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('menu_item_options', [
            'menu_item_id' => $menuItem->id,
            'type' => 'variant',
            'group_name' => 'Level pedas',
            'name' => 'Tidak pedas',
        ]);
    }
}
