<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Notifications\OrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_receives_notification_when_seller_updates_status(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'processing', 'paid');

        $owner->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($owner)
            ->withSession(['two_factor_passed' => true])
            ->patch(route('seller.orders.update', $order), ['status' => 'preparing'])
            ->assertRedirect(route('seller.orders.index'));

        Notification::assertSentTo($buyer, OrderNotification::class, function (OrderNotification $notification): bool {
            return $notification->type === 'order_status'
                && $notification->title === 'Pesanan sedang disiapkan';
        });
    }

    public function test_chat_message_notifies_the_other_participant(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant, 'processing', 'paid');

        $this->actingAs($buyer)
            ->post(route('orders.chat.store', $order->order_number), ['body' => 'Pesanan sudah dibayar?'])
            ->assertRedirect(route('orders.chat', $order->order_number));

        Notification::assertSentTo($owner, OrderNotification::class, function (OrderNotification $notification): bool {
            return $notification->type === 'chat'
                && $notification->message === 'Pesanan sudah dibayar?';
        });
        Notification::assertNotSentTo($buyer, OrderNotification::class);
    }

    public function test_notification_center_is_tenant_isolated_and_mark_as_read(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $notification = $buyer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => OrderNotification::class,
            'data' => [
                'title' => 'Pesanan sedang disiapkan',
                'message' => 'Pesananmu sedang disiapkan.',
                'url' => '/orders/JAJ-NOTIF',
                'type' => 'order_status',
            ],
        ]);
        $otherBuyer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => OrderNotification::class,
            'data' => [
                'title' => 'Pesanan orang lain',
                'message' => 'Tidak boleh terlihat.',
                'url' => '/orders/JAJ-OTHER',
                'type' => 'order_status',
            ],
        ]);

        $this->actingAs($buyer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pesananmu sedang disiapkan.')
            ->assertDontSee('Tidak boleh terlihat.');

        $this->patch(route('notifications.read', $notification->id))
            ->assertRedirect('/orders/JAJ-NOTIF');

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($otherBuyer)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();
    }

    public function test_user_can_store_push_subscription(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-subscription';

        $this->actingAs($buyer)
            ->postJson(route('notifications.push-subscriptions.store'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'public-key',
                    'auth' => 'auth-token',
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $buyer->id,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => 'public-key',
            'auth_token' => 'auth-token',
        ]);
    }

    public function test_order_notification_has_web_push_payload(): void
    {
        $notification = new OrderNotification(
            'Pesanan siap diambil',
            'Pesanan JAJ-PUSH siap diambil.',
            '/orders/JAJ-PUSH',
            'order_status',
        );

        $this->assertSame([
            'title' => 'Pesanan siap diambil',
            'body' => 'Pesanan JAJ-PUSH siap diambil.',
            'url' => url('/orders/JAJ-PUSH'),
            'type' => 'order_status',
        ], $notification->toWebPush(User::factory()->make()));
    }

    private function createOrder(User $buyer, Restaurant $restaurant, string $status, string $paymentStatus): Order
    {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-NOTIF-'.$buyer->id.'-'.$restaurant->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'subtotal' => 15000,
            'total' => 15000,
        ]);
    }
}
