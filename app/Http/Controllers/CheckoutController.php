<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                ->withErrors(['cart' => 'Tambahkan menu ke keranjang sebelum checkout.']);
        }

        $subtotalCents = $cart->items->sum(
            fn (CartItem $item): int => (int) round((float) $item->menuItem->price * 100) * $item->quantity,
        );

        return view('checkout.show', [
            'cart' => $cart,
            'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $order = DB::transaction(function () use ($request): Order {
            $user = $request->user();
            $user->newQuery()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->lockForUpdate()->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang kosong. Tambahkan menu sebelum checkout.',
                ]);
            }

            $cartItems = $cart->items()->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang kosong. Tambahkan menu sebelum checkout.',
                ]);
            }

            $restaurant = Restaurant::query()
                ->lockForUpdate()
                ->findOrFail($cart->restaurant_id);

            if (! $restaurant->is_active || ! $restaurant->is_open) {
                throw ValidationException::withMessages([
                    'cart' => 'Restoran sedang tidak menerima pesanan. Keranjangmu belum diubah.',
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
                ) {
                    throw ValidationException::withMessages([
                        'cart' => 'Ada menu yang sudah tidak tersedia. Keranjangmu belum diubah.',
                    ]);
                }

                $unitPriceCents = (int) round((float) $menuItem->price * 100);
                $lineTotalCents = $unitPriceCents * $cartItem->quantity;
                $totalCents += $lineTotalCents;

                $orderItems[] = [
                    'menu_item_id' => $menuItem->id,
                    'item_name' => $menuItem->name,
                    'unit_price' => number_format($unitPriceCents / 100, 2, '.', ''),
                    'quantity' => $cartItem->quantity,
                    'line_total' => number_format($lineTotalCents / 100, 2, '.', ''),
                ];
            }

            $total = number_format($totalCents / 100, 2, '.', '');

            $order = Order::query()->create([
                'user_id' => $user->id,
                'restaurant_id' => $restaurant->id,
                'order_number' => Str::upper('JAJ-'.Str::ulid()),
                'buyer_name' => $user->name,
                'buyer_email' => $user->email,
                'status' => 'awaiting_payment',
                'payment_status' => 'pending',
                'subtotal' => $total,
                'total' => $total,
            ]);

            $order->items()->createMany($orderItems);
            $cart->delete();

            return $order;
        }, attempts: 3);

        return to_route('orders.show', $order->order_number)
            ->with('status', 'Pesanan dibuat. Pembayaran online belum tersedia, jadi pesanan masih menunggu pembayaran.');
    }
}
