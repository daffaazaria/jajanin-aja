<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_restaurant_and_unlock_seller_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create([
            'is_active' => false,
            'is_open' => false,
        ]);

        $this->actingAsWithTwoFactor($admin)
            ->get(route('admin.restaurants.index'))
            ->assertOk()
            ->assertSee($restaurant->name);

        $this->actingAsWithTwoFactor($seller)
            ->get(route('seller.menu-items.index'))
            ->assertRedirect(route('seller.dashboard'));

        $this->actingAsWithTwoFactor($admin)
            ->patch(route('admin.restaurants.update', $restaurant))
            ->assertRedirect(route('admin.restaurants.index'));

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant->id,
            'is_active' => true,
            'is_open' => false,
        ]);

        $this->actingAsWithTwoFactor($seller)
            ->get(route('seller.menu-items.index'))
            ->assertOk();
    }

    public function test_seller_can_manage_only_menu_belonging_to_approved_restaurants(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $otherSeller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create(['is_active' => true]);
        $otherRestaurant = Restaurant::factory()->for($otherSeller, 'owner')->create(['is_active' => true]);
        $category = Category::factory()->create();
        $otherMenuItem = MenuItem::factory()->for($otherRestaurant)->create();

        $this->actingAsWithTwoFactor($seller)
            ->post(route('seller.menu-items.store'), [
                'restaurant_id' => $restaurant->id,
                'category_id' => $category->id,
                'name' => 'Nasi Bakar',
                'description' => 'Menu baru',
                'price' => 22000,
                'is_available' => 1,
            ])
            ->assertRedirect(route('seller.menu-items.index'));

        $this->assertDatabaseHas('menu_items', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Nasi Bakar',
            'price' => '22000.00',
        ]);

        $this->get(route('seller.menu-items.edit', $otherMenuItem))
            ->assertNotFound();

        $this->post(route('seller.menu-items.store'), [
            'restaurant_id' => $otherRestaurant->id,
            'name' => 'Menu tidak sah',
            'price' => 10000,
        ])->assertSessionHasErrors('restaurant_id');
    }

    public function test_seller_can_advance_paid_order_one_step_at_a_time(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create(['is_active' => true]);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-SELLER-STATUS',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 10000,
            'total' => 10000,
        ]);

        $this->actingAsWithTwoFactor($seller)
            ->patch(route('seller.orders.update', $order), ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('processing', $order->fresh()->status);

        $this->patch(route('seller.orders.update', $order), ['status' => 'preparing'])
            ->assertRedirect(route('seller.orders.index'));

        $this->assertSame('preparing', $order->fresh()->status);
    }

    public function test_seller_can_toggle_only_their_approved_restaurant_availability(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $otherSeller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create([
            'is_active' => true,
            'is_open' => false,
        ]);
        $otherRestaurant = Restaurant::factory()->for($otherSeller, 'owner')->create(['is_active' => true]);

        $this->actingAsWithTwoFactor($seller)
            ->patch(route('seller.restaurants.availability', $restaurant), ['is_open' => '1'])
            ->assertRedirect(route('seller.dashboard'));

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant->id,
            'is_open' => true,
        ]);

        $this->patch(route('seller.restaurants.availability', $otherRestaurant), ['is_open' => '0'])
            ->assertNotFound();

        $this->assertDatabaseHas('restaurants', [
            'id' => $otherRestaurant->id,
            'is_open' => true,
        ]);
    }

    private function actingAsWithTwoFactor(User $user): static
    {
        $user->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $this->actingAs($user)->withSession(['two_factor_passed' => true]);
    }
}
