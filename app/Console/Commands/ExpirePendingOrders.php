<?php

namespace App\Console\Commands;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PickupSlot;
use App\Notifications\OrderNotification;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending';

    protected $description = 'Cancel unpaid orders that exceeded the payment timeout';

    public function handle(): int
    {
        $orders = Order::query()
            ->where('status', 'awaiting_payment')
            ->where('payment_status', 'pending')
            ->where('created_at', '<', now()->subMinutes(30))
            ->with(['user', 'restaurant.owner'])
            ->get();

        foreach ($orders as $order) {
            $order->forceFill([
                'status' => 'cancelled',
                'payment_status' => 'failed',
                'cancellation_reason' => 'Batas waktu pembayaran habis.',
                'cancelled_at' => now(),
            ])->save();
            $order->statusLogs()->create([
                'status' => 'cancelled',
                'notes' => 'Batas waktu pembayaran habis.',
            ]);
            foreach ($order->items()->whereNotNull('menu_item_id')->get() as $item) {
                MenuItem::query()
                    ->whereKey($item->menu_item_id)
                    ->whereNotNull('stock')
                    ->increment('stock', $item->quantity);
            }
            $order->couponUsage()->where('status', 'pending')->delete();
            if ($order->pickup_slot_id) {
                PickupSlot::query()->whereKey($order->pickup_slot_id)->where('booked_count', '>', 0)->decrement('booked_count');
            }
            $order->user?->notify(new OrderNotification(
                (string) __('Pesanan dibatalkan'),
                (string) __('Pesanan :order dibatalkan karena batas waktu pembayaran habis.', [
                    'order' => $order->order_number,
                ]),
                route('orders.show', $order->order_number),
                'order_cancelled',
            ));
        }

        $this->info('Expired '.$orders->count().' pending orders.');

        return self::SUCCESS;
    }
}
