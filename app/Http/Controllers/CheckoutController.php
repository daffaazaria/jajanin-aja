<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PickupSlot;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $cart = $request->user()->cart()
            ->with(['restaurant', 'items.menuItem'])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return to_route('cart.index')
                ->withErrors(['cart' => __('Tambahkan menu ke keranjang sebelum checkout.')]);
        }

        $subtotalCents = $cart->items->sum(
            fn (CartItem $item): int => ((int) round((float) $item->menuItem->price * 100)
                + collect($item->options ?? [])
                    ->sum(fn (array $option): int => (int) round((float) $option['price_adjustment'] * 100))) * $item->quantity,
        );

        return view('checkout.show', [
            'cart' => $cart,
            'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
            'pickupSlots' => $cart->restaurant->pickupSlots()
                ->where('date', '>=', today())
                ->whereColumn('booked_count', '<', 'capacity')
                ->orderBy('date')
                ->orderBy('start_time')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:32'],
            'pickup_slot_id' => ['nullable', 'integer', 'exists:pickup_slots,id'],
        ]);
        $notes = trim($validated['notes'] ?? '');

        $order = DB::transaction(function () use ($request, $notes, $validated): Order {
            $user = $request->user();
            $user->newQuery()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->lockForUpdate()->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'cart' => __('Keranjang kosong. Tambahkan menu sebelum checkout.'),
                ]);
            }

            $cartItems = $cart->items()->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => __('Keranjang kosong. Tambahkan menu sebelum checkout.'),
                ]);
            }

            $restaurant = Restaurant::query()
                ->lockForUpdate()
                ->findOrFail($cart->restaurant_id);
            $pickupSlot = null;
            if (! empty($validated['pickup_slot_id'])) {
                $pickupSlot = PickupSlot::query()
                    ->whereKey($validated['pickup_slot_id'])
                    ->where('restaurant_id', $restaurant->id)
                    ->where('date', '>=', today())
                    ->lockForUpdate()
                    ->first();
                if (! $pickupSlot || $pickupSlot->booked_count >= $pickupSlot->capacity) {
                    throw ValidationException::withMessages([
                        'pickup_slot_id' => __('Slot pickup tidak tersedia.'),
                    ]);
                }
            }

            if (! $restaurant->is_active || ! $restaurant->is_open) {
                throw ValidationException::withMessages([
                    'cart' => __('Restoran sedang tidak menerima pesanan. Keranjangmu belum diubah.'),
                ]);
            }

            $menuItems = MenuItem::query()
                ->whereIn('id', $cartItems->pluck('menu_item_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalCents = 0;
            $orderItems = [];

            foreach ($cartItems as $cartItem) {
                $menuItem = $menuItems->get($cartItem->menu_item_id);

                if (
                    ! $menuItem
                    || (int) $menuItem->restaurant_id !== (int) $restaurant->id
                    || ! $menuItem->is_available
                    || ($menuItem->stock !== null && $menuItem->stock < $cartItem->quantity)
                ) {
                    throw ValidationException::withMessages([
                        'cart' => __('Ada menu yang sudah tidak tersedia. Keranjangmu belum diubah.'),
                    ]);
                }

                $optionAdjustmentCents = collect($cartItem->options ?? [])
                    ->sum(fn (array $option): int => (int) round((float) $option['price_adjustment'] * 100));
                $unitPriceCents = (int) round((float) $menuItem->price * 100) + $optionAdjustmentCents;
                $lineTotalCents = $unitPriceCents * $cartItem->quantity;
                $totalCents += $lineTotalCents;

                $orderItems[] = [
                    'menu_item_id' => $menuItem->id,
                    'item_name' => $menuItem->name,
                    'unit_price' => number_format($unitPriceCents / 100, 2, '.', ''),
                    'quantity' => $cartItem->quantity,
                    'line_total' => number_format($lineTotalCents / 100, 2, '.', ''),
                    'options' => $cartItem->options ?? [],
                ];
            }

            $total = number_format($totalCents / 100, 2, '.', '');
            $discountCents = 0;
            $couponCode = null;
            $coupon = null;
            if (! empty($validated['coupon_code'])) {
                $couponCode = strtoupper(trim($validated['coupon_code']));
                $coupon = Coupon::query()
                    ->where('code', $couponCode)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();
                if (! $coupon
                    || ($coupon->restaurant_id && (int) $coupon->restaurant_id !== (int) $restaurant->id)
                    || ($coupon->starts_at && now()->lt($coupon->starts_at))
                    || ($coupon->expires_at && now()->gt($coupon->expires_at))
                    || (float) $coupon->min_purchase > $totalCents / 100
                    || ($coupon->usage_limit !== null && $coupon->usages()->count() >= $coupon->usage_limit)
                    || ($coupon->per_user_limit !== null && $coupon->usages()->where('user_id', $user->id)->count() >= $coupon->per_user_limit)) {
                    throw ValidationException::withMessages([
                        'coupon_code' => __('Kode promo tidak valid atau sudah tidak dapat digunakan.'),
                    ]);
                }
                $discountCents = $coupon->type === 'percent'
                    ? (int) round($totalCents * (float) $coupon->value / 100)
                    : (int) round((float) $coupon->value * 100);
                if ($coupon->max_discount !== null) {
                    $discountCents = min($discountCents, (int) round((float) $coupon->max_discount * 100));
                }
                $discountCents = min($discountCents, $totalCents);
            }
            $totalCents -= $discountCents;
            $total = number_format($totalCents / 100, 2, '.', '');

            $order = Order::query()->create([
                'user_id' => $user->id,
                'restaurant_id' => $restaurant->id,
                'order_number' => Str::upper('JAJ-'.Str::ulid()),
                'buyer_name' => $user->name,
                'buyer_email' => $user->email,
                'notes' => $notes !== '' ? $notes : null,
                'coupon_code' => $couponCode,
                'discount' => number_format($discountCents / 100, 2, '.', ''),
                'pickup_slot_id' => $pickupSlot?->id,
                'status' => 'awaiting_payment',
                'payment_status' => 'pending',
                'subtotal' => $total,
                'total' => $total,
            ]);

            $order->items()->createMany($orderItems);
            if ($pickupSlot) {
                $pickupSlot->increment('booked_count');
            }
            if ($coupon) {
                $order->couponUsage()->create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user->id,
                    'discount_amount' => number_format($discountCents / 100, 2, '.', ''),
                    'status' => 'pending',
                ]);
            }
            foreach ($cartItems as $cartItem) {
                $menuItem = $menuItems->get($cartItem->menu_item_id);
                if ($menuItem->stock !== null) {
                    $menuItem->decrement('stock', $cartItem->quantity);
                }
            }
            $cart->delete();

            return $order;
        }, attempts: 3);

        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            return to_route('orders.show', $order->order_number)
                ->with('status', __('Pesanan dibuat. Konfigurasi pembayaran Midtrans belum tersedia.'));
        }

        $grossAmount = (int) round((float) $order->total);
        $midtransOrderId = 'JAJ-'.Str::upper(Str::ulid());
        $isProduction = (bool) config('services.midtrans.is_production');
        $baseUrl = $isProduction
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->post($baseUrl.'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $midtransOrderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $order->buyer_name,
                    'email' => $order->buyer_email,
                ],
                'item_details' => $order->items->map(fn ($item): array => [
                    'id' => (string) $item->menu_item_id,
                    'price' => (int) round((float) $item->unit_price),
                    'quantity' => $item->quantity,
                    'name' => $item->item_name,
                ])->all(),
                'callbacks' => [
                    'finish' => route('orders.show', $order->order_number),
                ],
                'notification_url' => route('midtrans.notification'),
            ]);

        if (! $response->successful()) {
            $order->update([
                'midtrans_order_id' => $midtransOrderId,
            ]);

            report('Midtrans Snap transaction could not be created: '.$response->body());

            return to_route('orders.show', $order->order_number)
                ->withErrors(['payment' => __('Pembayaran Midtrans sementara tidak tersedia. Silakan coba lagi.')]);
        }

        $snap = $response->json();
        $redirectUrl = $snap['redirect_url'] ?? null;

        if (! is_string($redirectUrl) || $redirectUrl === '') {
            return to_route('orders.show', $order->order_number)
                ->withErrors(['payment' => __('Midtrans tidak mengembalikan tautan pembayaran.')]);
        }

        $order->update([
            'midtrans_order_id' => $midtransOrderId,
            'midtrans_redirect_url' => $redirectUrl,
        ]);

        return redirect()->away($redirectUrl);
    }
}
