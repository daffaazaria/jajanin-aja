<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_review_a_completed_paid_order_once(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['name' => 'Resto Ulasan']);
        $order = $this->createOrder($buyer, $restaurant, 'completed', 'paid');

        $this->actingAs($buyer)
            ->post(route('orders.review.store', $order->order_number), [
                'rating' => 5,
                'comment' => 'Makanannya enak dan siap tepat waktu.',
            ])
            ->assertRedirect(route('orders.show', $order->order_number));

        $this->assertDatabaseHas('restaurant_reviews', [
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'rating' => 5,
            'comment' => 'Makanannya enak dan siap tepat waktu.',
        ]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Makanannya enak dan siap tepat waktu.')
            ->assertSee('5,0');

        $this->post(route('orders.review.store', $order->order_number), [
            'rating' => 4,
            'comment' => 'Kedua ulasan.',
        ])
            ->assertSessionHasErrors('review');
    }

    public function test_review_requires_completed_paid_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = $this->createOrder($buyer, $restaurant, 'preparing', 'paid');

        $this->actingAs($buyer)
            ->post(route('orders.review.store', $order->order_number), ['rating' => 4])
            ->assertSessionHasErrors('order');
    }

    public function test_buyer_cannot_review_another_buyer_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = $this->createOrder($buyer, $restaurant, 'completed', 'paid');

        $this->actingAs($otherBuyer)
            ->post(route('orders.review.store', $order->order_number), ['rating' => 5])
            ->assertNotFound();
    }

    private function createOrder(User $buyer, Restaurant $restaurant, string $status, string $paymentStatus): Order
    {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-REVIEW-'.$buyer->id.'-'.$restaurant->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'subtotal' => 15000,
            'total' => 15000,
        ]);
    }
}
