<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PickupSlot;
use App\Models\RefundRequest;
use App\Notifications\OrderNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderCancellationController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        $order = $request->user()->orders()
            ->whereKey($order->getKey())
            ->firstOrFail();

        if (! in_array($order->status, ['awaiting_payment', 'processing'], true)) {
            throw ValidationException::withMessages([
                'order' => __('Pesanan tidak dapat dibatalkan pada status ini.'),
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->cancel($order, $request->user()->id, $validated['reason']);

        return to_route('orders.show', $order->order_number)
            ->with('status', __('Pesanan dibatalkan.'));
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $order = Order::query()
            ->whereKey($order->getKey())
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner'))
            ->firstOrFail();

        if ($order->status !== 'processing' || $order->payment_status !== 'paid') {
            throw ValidationException::withMessages([
                'order' => __('Pesanan hanya dapat ditolak saat sudah dibayar dan masih diterima.'),
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->cancel($order, $request->user()->id, $validated['reason']);

        return to_route('seller.orders.index')
            ->with('status', __('Pesanan ditolak.'));
    }

    private function cancel(Order $order, int $changedBy, string $reason): void
    {
        $order->forceFill([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_by' => $changedBy,
            'cancelled_at' => now(),
        ])->save();

        $order->statusLogs()->create([
            'changed_by' => $changedBy,
            'status' => 'cancelled',
            'notes' => $reason,
        ]);

        $this->restoreStock($order);
        $order->couponUsage()->where('status', 'pending')->delete();
        if ($order->pickup_slot_id) {
            PickupSlot::query()->whereKey($order->pickup_slot_id)->where('booked_count', '>', 0)->decrement('booked_count');
        }

        if ($order->payment_status === 'paid') {
            RefundRequest::query()->create([
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'amount' => $order->total,
                'reason' => $reason,
                'status' => 'pending',
            ]);
        }

        $order->loadMissing(['user', 'restaurant.owner']);
        $order->user->notify(new OrderNotification(
            (string) __('Pesanan dibatalkan'),
            (string) __('Pesanan :order dibatalkan. :reason', [
                'order' => $order->order_number,
                'reason' => $reason,
            ]),
            route('orders.show', $order->order_number),
            'order_cancelled',
        ));
        if ($order->restaurant->owner) {
            $order->restaurant->owner->notify(new OrderNotification(
                (string) __('Pesanan dibatalkan'),
                (string) __('Pesanan :order dibatalkan. :reason', [
                    'order' => $order->order_number,
                    'reason' => $reason,
                ]),
                route('seller.orders.index'),
                'order_cancelled',
            ));
        }
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items()->whereNotNull('menu_item_id')->get() as $item) {
            MenuItem::query()
                ->whereKey($item->menu_item_id)
                ->whereNotNull('stock')
                ->increment('stock', $item->quantity);
        }
    }
}
