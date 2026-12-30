<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        $order = $request->user()->orders()
            ->with('items')
            ->whereKey($order->getKey())
            ->where('status', 'completed')
            ->firstOrFail();
        $menuIds = $order->items->pluck('menu_item_id')->filter()->all();
        $menuItems = MenuItem::query()->whereIn('id', $menuIds)->with('restaurant')->get()->keyBy('id');
        if ($menuItems->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => __('Menu pesanan lama sudah tidak tersedia.'),
            ]);
        }
        DB::transaction(function () use ($request, $order, $menuItems): void {
            $cart = $request->user()->cart()->lockForUpdate()->first();
            if ($cart && (int) $cart->restaurant_id !== (int) $order->restaurant_id) {
                throw ValidationException::withMessages([
                    'cart' => __('Keranjangmu berisi restoran lain. Kosongkan keranjang sebelum reorder.'),
                ]);
            }
            $cart ??= $request->user()->cart()->create(['restaurant_id' => $order->restaurant_id]);
            foreach ($order->items as $item) {
                $menuItem = $menuItems->get($item->menu_item_id);
                if (! $menuItem || ! $menuItem->is_available || ! $menuItem->restaurant->is_open) {
                    throw ValidationException::withMessages([
                        'order' => __('Ada menu yang sudah tidak tersedia.'),
                    ]);
                }
                $cartItem = $cart->items()->firstOrCreate(
                    ['menu_item_id' => $menuItem->id, 'option_signature' => ''],
                    ['quantity' => $item->quantity],
                );
                if (! $cartItem->wasRecentlyCreated) {
                    $cartItem->increment('quantity', $item->quantity);
                }
            }
        });

        return to_route('cart.index')->with('status', __('Pesanan lama ditambahkan ke keranjang.'));
    }
}
