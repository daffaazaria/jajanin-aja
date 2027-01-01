<?php

namespace Tests\Feature;

use App\Channels\WebPushChannel;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\Restaurant;
use App\Models\User;
use App\Notifications\OrderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\WebPush;
use Mockery;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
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

    public function test_vapid_public_key_endpoint_returns_key(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)
            ->getJson(route('notifications.vapid-public-key'))
            ->assertOk()
            ->assertJsonStructure(['publicKey']);

        $this->assertNotEmpty($response->json('publicKey'));
    }

    public function test_user_can_delete_push_subscription(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $endpoint = 'https://fcm.googleapis.com/fcm/send/delete-me';

        PushSubscription::factory()->create([
            'user_id' => $buyer->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => 'some-public-key',
            'auth_token' => 'some-auth-token',
            'content_encoding' => 'aes128gcm',
        ]);

        $this->actingAs($buyer)
            ->deleteJson(route('notifications.push-subscriptions.destroy'), [
                'endpoint' => $endpoint,
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('push_subscriptions', [
            'user_id' => $buyer->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);
    }

    public function test_push_subscription_delete_is_tenant_isolated(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $endpoint = 'https://fcm.googleapis.com/fcm/send/someone-elses';

        PushSubscription::factory()->create([
            'user_id' => $otherBuyer->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => 'pk',
            'auth_token' => 'at',
            'content_encoding' => 'aes128gcm',
        ]);

        // Buyer trying to delete someone else's subscription (same endpoint) must
        // not delete the other user's row.
        $this->actingAs($buyer)
            ->deleteJson(route('notifications.push-subscriptions.destroy'), [
                'endpoint' => $endpoint,
            ])
            ->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $otherBuyer->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);
    }

    public function test_web_push_channel_sends_to_all_subscriptions(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        PushSubscription::factory()->count(2)->create([
            'user_id' => $buyer->id,
            'content_encoding' => 'aes128gcm',
        ]);

        $notification = new OrderNotification(
            'Test Push',
            'Body test.',
            '/orders/JAJ-PUSH',
            'order_status',
        );

        $mockRequest = Mockery::mock(RequestInterface::class);
        $mockRequest->shouldReceive('getUri->__toString')->andReturn('https://push.example.com/sub/1');

        $mockResponse = Mockery::mock(ResponseInterface::class);
        $mockResponse->shouldReceive('getStatusCode')->andReturn(201);

        $successReport = new MessageSentReport($mockRequest, $mockResponse, true, 'OK');

        $mockWebPush = Mockery::mock(WebPush::class);
        $mockWebPush->shouldReceive('setReuseVAPIDHeaders')->once()->andReturnSelf();
        $mockWebPush->shouldReceive('queueNotification')->twice();
        $mockWebPush->shouldReceive('flush')->once()->andReturn(
            (function () use ($successReport) {
                yield $successReport;
            })()
        );

        $this->app->bind(WebPush::class, fn () => $mockWebPush);

        $channel = $this->app->make(WebPushChannel::class);
        $channel->send($buyer, $notification);

        // Reaching here without exception confirms flush was iterated correctly.
        $this->assertTrue(true);
    }

    public function test_web_push_channel_deletes_expired_subscriptions(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $endpoint = 'https://push.example.com/sub/expired';

        $subscription = PushSubscription::factory()->create([
            'user_id' => $buyer->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'content_encoding' => 'aes128gcm',
        ]);

        $notification = new OrderNotification('Test', 'Body.', '/orders/X', 'order_status');

        $mockRequest = Mockery::mock(RequestInterface::class);
        $mockRequest->shouldReceive('getUri->__toString')->andReturn($endpoint);

        $mockResponse = Mockery::mock(ResponseInterface::class);
        $mockResponse->shouldReceive('getStatusCode')->andReturn(410);

        $expiredReport = new MessageSentReport($mockRequest, $mockResponse, false, 'Gone');

        $mockWebPush = Mockery::mock(WebPush::class);
        $mockWebPush->shouldReceive('setReuseVAPIDHeaders')->once()->andReturnSelf();
        $mockWebPush->shouldReceive('queueNotification')->once();
        $mockWebPush->shouldReceive('flush')->once()->andReturn(
            (function () use ($expiredReport) {
                yield $expiredReport;
            })()
        );

        $this->app->bind(WebPush::class, fn () => $mockWebPush);

        $channel = $this->app->make(WebPushChannel::class);
        $channel->send($buyer, $notification);

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $subscription->id]);
    }

    public function test_web_push_channel_skips_send_when_no_subscriptions(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $notification = new OrderNotification('Test', 'Body.', '/orders/X', 'order_status');

        $mockWebPush = Mockery::mock(WebPush::class);
        $mockWebPush->shouldNotReceive('queueNotification');

        $this->app->bind(WebPush::class, fn () => $mockWebPush);

        $channel = $this->app->make(WebPushChannel::class);
        $channel->send($buyer, $notification);

        $this->assertTrue(true);
    }

    public function test_order_notification_via_excludes_webpush_when_browser_disabled(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        PushSubscription::factory()->create([
            'user_id' => $buyer->id,
            'content_encoding' => 'aes128gcm',
        ]);

        $buyer->notificationPreference()->create(['browser_enabled' => false]);

        $notification = new OrderNotification('Test', 'Body.', '/orders/X', 'order_status');
        $channels = $notification->via($buyer);

        $this->assertNotContains(WebPushChannel::class, $channels);
    }

    public function test_order_notification_via_excludes_webpush_when_no_subscription(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $notification = new OrderNotification('Test', 'Body.', '/orders/X', 'order_status');
        $channels = $notification->via($buyer);

        $this->assertNotContains(WebPushChannel::class, $channels);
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
