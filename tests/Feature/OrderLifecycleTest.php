<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_cancel_paid_processing_order_and_create_refund_request(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'processing', 'paid');

        $this->actingAs($buyer)
            ->post(route('orders.cancel', $order->order_number), ['reason' => 'Saya berubah pikiran.'])
            ->assertRedirect(route('orders.show', $order->order_number));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('refund_requests', [
            'order_id' => $order->id,
            'status' => 'pending',
            'reason' => 'Saya berubah pikiran.',
        ]);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'status' => 'cancelled',
            'notes' => 'Saya berubah pikiran.',
        ]);
    }

    public function test_seller_can_reject_paid_processing_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'processing', 'paid');

        $this->actingAsWithTwoFactor($owner)
            ->post(route('seller.orders.reject', $order), ['reason' => 'Bahan habis.'])
            ->assertRedirect(route('seller.orders.index'));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('refund_requests', [
            'order_id' => $order->id,
            'status' => 'pending',
            'reason' => 'Bahan habis.',
        ]);
    }

    public function test_seller_can_set_estimated_pickup_time(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'processing', 'paid');
        $estimatedPickup = now()->addMinutes(45)->format('Y-m-d H:i:s');

        $this->actingAsWithTwoFactor($owner)
            ->patch(route('seller.orders.update', $order), [
                'status' => 'preparing',
                'estimated_pickup_at' => $estimatedPickup,
            ])
            ->assertRedirect(route('seller.orders.index'));

        $this->assertSame($estimatedPickup, $order->fresh()->estimated_pickup_at->format('Y-m-d H:i:s'));
    }

    public function test_pending_payment_timeout_cancels_old_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'awaiting_payment', 'pending');
        $order->forceFill([
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ])->save();

        $this->artisan('orders:expire-pending')
            ->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $order->fresh()->payment_status);
    }

    public function test_admin_can_approve_refund_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'cancelled', 'paid');
        $refund = RefundRequest::query()->create([
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'amount' => $order->total,
            'reason' => 'Pesanan dibatalkan.',
            'status' => 'pending',
        ]);

        $this->actingAsWithTwoFactor($admin)
            ->patch(route('admin.refunds.approve', $refund))
            ->assertRedirect();

        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    private function createOrder(User $buyer, Restaurant $restaurant, string $status, string $paymentStatus): Order
    {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-LIFECYCLE-'.$buyer->id.'-'.$restaurant->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'subtotal' => 15000,
            'total' => 15000,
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
