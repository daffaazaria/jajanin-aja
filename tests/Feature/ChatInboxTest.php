<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_sees_only_their_chat_inbox_and_unread_count(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $ownOrder = $this->createOrder($buyer, $restaurant, 'JAJ-INBOX-OWN');
        $otherOrder = $this->createOrder($otherBuyer, $restaurant, 'JAJ-INBOX-OTHER');
        $ownOrder->messages()->create([
            'sender_id' => $owner->id,
            'body' => 'Pesanan sedang disiapkan.',
        ]);
        $otherOrder->messages()->create([
            'sender_id' => $owner->id,
            'body' => 'Pesanan orang lain.',
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.chat.inbox'))
            ->assertOk()
            ->assertSee('JAJ-INBOX-OWN')
            ->assertDontSee('JAJ-INBOX-OTHER')
            ->assertSee('Pesanan sedang disiapkan.')
            ->assertSee('1');

        $this->get(route('orders.chat', $ownOrder->order_number))
            ->assertOk();

        $this->assertDatabaseHas('order_chat_reads', [
            'order_id' => $ownOrder->id,
            'user_id' => $buyer->id,
            'last_read_message_id' => $ownOrder->messages()->firstOrFail()->id,
        ]);
    }

    public function test_seller_sees_only_chats_for_their_restaurants(): void
    {
        $owner = User::factory()->create(['role' => 'seller']);
        $otherOwner = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $otherRestaurant = Restaurant::factory()->for($otherOwner, 'owner')->create(['is_active' => true]);
        $ownOrder = $this->createOrder($buyer, $restaurant, 'JAJ-SELLER-OWN');
        $otherOrder = $this->createOrder($buyer, $otherRestaurant, 'JAJ-SELLER-OTHER');
        $ownOrder->messages()->create([
            'sender_id' => $buyer->id,
            'body' => 'Pesanan saya sudah dibayar.',
        ]);
        $otherOrder->messages()->create([
            'sender_id' => $buyer->id,
            'body' => 'Pesanan resto lain.',
        ]);

        $this->actingAs($owner)
            ->get(route('orders.chat.inbox'))
            ->assertOk()
            ->assertSee('JAJ-SELLER-OWN')
            ->assertDontSee('JAJ-SELLER-OTHER')
            ->assertSee('Pesanan saya sudah dibayar.');
    }

    private function createOrder(User $buyer, Restaurant $restaurant, string $orderNumber): Order
    {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => $orderNumber,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 15000,
            'total' => 15000,
        ]);
    }
}
