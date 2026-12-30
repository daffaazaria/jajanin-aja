<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_checkout_with_valid_fixed_coupon(): void
    {
        config()->set('services.midtrans.server_key', '');
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['is_open' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create(['price' => 30000]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);
        Coupon::query()->create([
            'restaurant_id' => $restaurant->id,
            'code' => 'HEMAT5000',
            'name' => 'Hemat 5000',
            'type' => 'fixed',
            'value' => 5000,
            'min_purchase' => 25000,
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['coupon_code' => 'hemat5000'])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('HEMAT5000', $order->coupon_code);
        $this->assertSame('5000.00', $order->discount);
        $this->assertSame('25000.00', $order->total);
        $this->assertDatabaseHas('coupon_usages', [
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'status' => 'pending',
            'discount_amount' => '5000.00',
        ]);
    }

    public function test_invalid_coupon_is_rejected(): void
    {
        config()->set('services.midtrans.server_key', '');
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['is_open' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create(['price' => 30000]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['coupon_code' => 'TIDAKADA'])
            ->assertSessionHasErrors('coupon_code');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_seller_can_create_coupon_for_owned_restaurant(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create(['is_active' => true]);
        $seller->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($seller)
            ->withSession(['two_factor_passed' => true])
            ->post(route('seller.coupons.store'), [
                'restaurant_id' => $restaurant->id,
                'code' => 'promo10',
                'name' => 'Promo 10%',
                'type' => 'percent',
                'value' => 10,
                'min_purchase' => 20000,
                'usage_limit' => 100,
                'per_user_limit' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('coupons', [
            'restaurant_id' => $restaurant->id,
            'code' => 'PROMO10',
            'type' => 'percent',
            'value' => '10.00',
        ]);
    }
}
