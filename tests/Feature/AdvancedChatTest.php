<?php

namespace Tests\Feature;

use App\Events\ChatMessageSent;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdvancedChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_send_reply_and_image_attachment(): void
    {
        Event::fake([ChatMessageSent::class]);
        Storage::fake('public');
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant);
        $original = $order->messages()->create([
            'sender_id' => $owner->id,
            'body' => 'Pesanan sedang disiapkan.',
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.chat.store', $order->order_number), [
                'body' => 'Terima kasih.',
                'reply_to_message_id' => $original->id,
                'attachment' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect(route('orders.chat', $order->order_number));

        $message = $order->messages()->where('sender_id', $buyer->id)->firstOrFail();
        $this->assertSame($original->id, $message->reply_to_message_id);
        $this->assertNotNull($message->attachment_path);
        Storage::disk('public')->assertExists($message->attachment_path);
        Event::assertDispatched(ChatMessageSent::class, fn (ChatMessageSent $event): bool => $event->orderNumber === $order->order_number
            && $event->message->id === $message->id);
    }

    public function test_sender_can_edit_and_soft_delete_own_message(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant);
        $message = $order->messages()->create([
            'sender_id' => $buyer->id,
            'body' => 'Pesan lama.',
        ]);

        $this->actingAs($buyer)
            ->patch(route('orders.chat.update', [$order->order_number, $message]), ['body' => 'Pesan baru.'])
            ->assertRedirect();
        $this->assertSame('Pesan baru.', $message->fresh()->body);
        $this->assertNotNull($message->fresh()->edited_at);

        $this->delete(route('orders.chat.destroy', [$order->order_number, $message]))
            ->assertRedirect();
        $this->assertNull($message->fresh()->body);
        $this->assertNotNull($message->fresh()->deleted_at);
    }

    public function test_typing_status_is_visible_to_other_participant(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant);

        $this->actingAs($buyer)
            ->postJson(route('orders.chat.typing', $order->order_number), ['typing' => true])
            ->assertOk();

        $this->actingAs($owner)
            ->getJson(route('orders.chat.typing-status', $order->order_number))
            ->assertOk()
            ->assertJsonPath('typing', true)
            ->assertJsonPath('name', $buyer->name);
    }

    public function test_order_participant_can_authorize_private_channel(): void
    {
        config()->set('broadcasting.default', 'reverb');
        config()->set('broadcasting.connections.reverb.key', 'jajanin-local-key');
        config()->set('broadcasting.connections.reverb.secret', 'jajanin-local-secret');
        config()->set('broadcasting.connections.reverb.app_id', '123456');
        require base_path('routes/channels.php');
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'seller']);
        $restaurant = Restaurant::factory()->for($owner, 'owner')->create(['is_active' => true]);
        $order = $this->createOrder($buyer, $restaurant);
        $channelCallback = Broadcast::getChannels()->get('order.{orderNumber}');
        $this->assertNotNull($channelCallback);
        $this->assertTrue($channelCallback($buyer, $order->order_number));

        $this->actingAs($buyer)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123.456',
                'channel_name' => 'private-order.'.$order->order_number,
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->actingAs($owner)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123.456',
                'channel_name' => 'private-order.'.$order->order_number,
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    private function createOrder(User $buyer, Restaurant $restaurant): Order
    {
        return Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-ADVANCED-'.$buyer->id.'-'.$restaurant->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 15000,
            'total' => 15000,
        ]);
    }
}
