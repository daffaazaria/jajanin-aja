<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoritesAndOrderChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_save_and_remove_a_menu_favorite(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['is_active' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create([
            'name' => 'Mie Ayam Favorit',
            'is_available' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('favorites.store', $menuItem))
            ->assertRedirect();

        $this->assertDatabaseHas('menu_favorites', [
            'user_id' => $buyer->id,
            'menu_item_id' => $menuItem->id,
        ]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('♥ Tersimpan · Hapus favorit');

        $this->get(route('favorites.index'))
            ->assertOk()
            ->assertSee('Mie Ayam Favorit');

        $this->delete(route('favorites.destroy', $menuItem))
            ->assertRedirect();

        $this->assertDatabaseMissing('menu_favorites', [
            'user_id' => $buyer->id,
            'menu_item_id' => $menuItem->id,
        ]);
    }

    public function test_favorite_requires_buyer_role_and_available_menu(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->create(['is_active' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create(['is_available' => false]);

        $this->actingAs($seller)
            ->post(route('favorites.store', $menuItem))
            ->assertForbidden();

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)
            ->post(route('favorites.store', $menuItem))
            ->assertNotFound();
    }

    public function test_buyer_can_save_remove_and_view_a_restaurant_favorite(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create([
            'name' => 'Warung Favorit',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('restaurant-favorites.store', $restaurant))
            ->assertRedirect();

        $this->assertDatabaseHas('restaurant_favorites', [
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('♥ Restoran tersimpan · Hapus favorit');

        $this->get(route('restaurant-favorites.index'))
            ->assertOk()
            ->assertSee('Warung Favorit');

        $this->delete(route('restaurant-favorites.destroy', $restaurant))
            ->assertRedirect();

        $this->assertDatabaseMissing('restaurant_favorites', [
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
    }

    public function test_restaurant_favorite_requires_buyer_role_and_active_restaurant(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->create(['is_active' => false]);

        $this->actingAs($seller)
            ->post(route('restaurant-favorites.store', $restaurant))
            ->assertForbidden();

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)
            ->post(route('restaurant-favorites.store', $restaurant))
            ->assertNotFound();
    }

    public function test_buyer_and_restaurant_owner_can_chat_about_an_existing_order_only(): void
    {
        $owner = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $otherSeller = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-CHAT-TEST',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'subtotal' => 12000,
            'total' => 12000,
        ]);

        $this->actingAs($otherBuyer)
            ->get(route('orders.chat', $order->order_number))
            ->assertNotFound();

        $this->actingAs($otherSeller)
            ->get(route('orders.chat', $order->order_number))
            ->assertNotFound();

        $this->actingAs($buyer)
            ->post(route('orders.chat.store', $order->order_number), ['body' => 'Pesanan sudah diterima?'])
            ->assertRedirect(route('orders.chat', $order->order_number));

        $this->assertDatabaseHas('order_messages', [
            'order_id' => $order->id,
            'sender_id' => $buyer->id,
            'body' => 'Pesanan sudah diterima?',
        ]);

        $this->actingAs($owner)
            ->get(route('orders.chat', $order->order_number))
            ->assertOk()
            ->assertSee('Pesanan sudah diterima?');

        $this->post(route('orders.chat.store', $order->order_number), ['body' => 'Ya, sedang disiapkan.'])
            ->assertRedirect();

        $this->assertDatabaseHas('order_messages', [
            'order_id' => $order->id,
            'sender_id' => $owner->id,
            'body' => 'Ya, sedang disiapkan.',
        ]);
    }

    public function test_order_participant_can_fetch_only_new_chat_messages(): void
    {
        $owner = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-CHAT-POLL',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'subtotal' => 12000,
            'total' => 12000,
        ]);
        $earlierMessage = $order->messages()->create([
            'sender_id' => $buyer->id,
            'body' => 'Pesanan sudah diterima?',
        ]);
        $newMessage = $order->messages()->create([
            'sender_id' => $owner->id,
            'body' => 'Ya, sedang disiapkan.',
        ]);

        $this->actingAs($buyer)
            ->getJson(route('orders.chat.messages', [
                'order' => $order->order_number,
                'after' => $earlierMessage->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $newMessage->id)
            ->assertJsonPath('messages.0.sender_id', $owner->id)
            ->assertJsonPath('messages.0.sender_name', $owner->name)
            ->assertJsonPath('messages.0.body', 'Ya, sedang disiapkan.');

        $this->actingAs($otherBuyer)
            ->getJson(route('orders.chat.messages', $order->order_number))
            ->assertNotFound();
    }
}
