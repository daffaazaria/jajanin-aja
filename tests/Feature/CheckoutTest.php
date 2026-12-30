<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_review_their_cart_before_checkout(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['name' => 'Warung Contoh']);
        $menuItem = MenuItem::factory()->for($restaurant)->create([
            'name' => 'Nasi Ayam',
            'price' => 18000,
        ]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 2,
        ]);

        $this->actingAs($buyer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Warung Contoh')
            ->assertSee('Nasi Ayam')
            ->assertSee('Rp36.000')
            ->assertSee('Bayar dengan Midtrans');
    }

    public function test_checkout_creates_order_snapshots_and_clears_the_cart(): void
    {
        $buyer = User::factory()->create([
            'name' => 'Pembeli Contoh',
            'email' => 'buyer@example.com',
            'role' => 'buyer',
        ]);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create([
            'name' => 'Nasi Ayam',
            'price' => 15000,
        ]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 2,
        ]);

        $menuItem->update([
            'name' => 'Nasi Ayam Spesial',
            'price' => 17500,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['total' => 1])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('awaiting_payment', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('35000.00', $order->total);
        $this->assertSame('Pembeli Contoh', $order->buyer_name);
        $this->assertSame('buyer@example.com', $order->buyer_email);

        $orderItem = $order->items()->firstOrFail();
        $this->assertSame('Nasi Ayam Spesial', $orderItem->item_name);
        $this->assertSame('17500.00', $orderItem->unit_price);
        $this->assertSame(2, $orderItem->quantity);
        $this->assertSame('35000.00', $orderItem->line_total);

        $this->assertDatabaseMissing('carts', ['id' => $cart->id]);
        $this->assertDatabaseCount('cart_items', 0);

        $this->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Nasi Ayam Spesial');
    }

    public function test_buyer_can_add_a_note_for_the_restaurant_during_checkout(): void
    {
        config()->set('services.midtrans.server_key', '');

        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->for($seller, 'owner')->create(['is_active' => true]);
        $menuItem = MenuItem::factory()->for($restaurant)->create();
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['notes' => 'Tidak pedas, sambal dipisah'])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'notes' => 'Tidak pedas, sambal dipisah',
        ]);

        $this->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Tidak pedas, sambal dipisah');

        $seller->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($seller)
            ->withSession(['two_factor_passed' => true])
            ->get(route('seller.orders.index'))
            ->assertOk()
            ->assertSee('Tidak pedas, sambal dipisah');
    }

    public function test_checkout_rejects_notes_longer_than_500_characters(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create();
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cartItem = $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'), ['notes' => str_repeat('a', 501)])
            ->assertSessionHasErrors('notes');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
    }

    public function test_checkout_does_not_create_an_order_if_a_menu_is_no_longer_available(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create();
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cartItem = $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 1,
        ]);
        $menuItem->update(['is_available' => false]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
    }

    public function test_checkout_requires_a_non_empty_cart_and_buyer_account(): void
    {
        $this->get(route('checkout.show'))
            ->assertRedirect(route('login'));

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)
            ->get(route('checkout.show'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->post(route('checkout.store'))
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_buyer_cannot_view_another_buyers_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-01TESTORDER',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'subtotal' => 10000,
            'total' => 10000,
        ]);

        $this->actingAs($otherBuyer)
            ->get(route('orders.show', $order->order_number))
            ->assertNotFound();
    }

    public function test_pending_order_with_midtrans_url_can_resume_payment(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-RESUME-PAYMENT',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'subtotal' => 10000,
            'total' => 10000,
            'midtrans_redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test-token',
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Lanjutkan pembayaran')
            ->assertSee($order->midtrans_redirect_url);
    }

    public function test_paid_order_does_not_offer_to_resume_payment(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-PAID-ORDER',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 10000,
            'total' => 10000,
            'midtrans_redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test-token',
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertDontSee('Lanjutkan pembayaran');
    }

    public function test_buyer_can_view_only_their_own_order_history(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create(['name' => 'Warung Riwayat']);
        $ownOrder = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-HISTORY-OWN',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'ready_for_pickup',
            'payment_status' => 'paid',
            'subtotal' => 25000,
            'total' => 25000,
        ]);
        $ownOrder->items()->create([
            'item_name' => 'Nasi Goreng',
            'unit_price' => 25000,
            'quantity' => 1,
            'line_total' => 25000,
        ]);
        Order::query()->create([
            'user_id' => $otherBuyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-HISTORY-OTHER',
            'buyer_name' => $otherBuyer->name,
            'buyer_email' => $otherBuyer->email,
            'status' => 'processing',
            'payment_status' => 'paid',
            'subtotal' => 18000,
            'total' => 18000,
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Riwayat Pesanan')
            ->assertSee('JAJ-HISTORY-OWN')
            ->assertSee('Warung Riwayat')
            ->assertSee('Rp25.000')
            ->assertSee('Siap diambil')
            ->assertDontSee('JAJ-HISTORY-OTHER');
    }

    public function test_order_history_requires_a_buyer_account(): void
    {
        $this->get(route('orders.index'))
            ->assertRedirect(route('login'));

        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)
            ->get(route('orders.index'))
            ->assertForbidden();
    }

    public function test_checkout_redirects_to_midtrans_snap_when_configured(): void
    {
        config()->set('services.midtrans.server_key', 'server-test');
        config()->set('services.midtrans.is_production', false);

        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token',
            ], 201),
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $menuItem = MenuItem::factory()->for($restaurant)->create(['price' => 15000]);
        $cart = Cart::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
        ]);
        $cart->items()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => 2,
        ]);

        $this->actingAs($buyer)
            ->post(route('checkout.store'))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token');

        $order = Order::query()->firstOrFail();
        $this->assertNotNull($order->midtrans_order_id);
        $this->assertSame(
            'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token',
            $order->midtrans_redirect_url,
        );

        Http::assertSent(fn ($request): bool => str($request->url())->is('https://app.sandbox.midtrans.com/snap/v1/transactions')
            && $request->hasHeader('Authorization')
        );
    }

    public function test_midtrans_webhook_marks_matching_order_as_paid(): void
    {
        config()->set('services.midtrans.server_key', 'server-test');

        $buyer = User::factory()->create(['role' => 'buyer']);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $buyer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-WEBHOOK-TEST',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'subtotal' => 30000,
            'total' => 30000,
            'midtrans_order_id' => 'JAJ-MIDTRANS-TEST',
        ]);

        $payload = [
            'order_id' => 'JAJ-MIDTRANS-TEST',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-transaction-123',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash('sha512',
            $payload['order_id'].$payload['status_code'].'30000.00'.'server-test'
        );

        $this->post(route('midtrans.notification'), $payload)
            ->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);
        $this->assertSame('midtrans-transaction-123', $order->midtrans_transaction_id);
        $this->assertNotNull($order->paid_at);
    }
}
