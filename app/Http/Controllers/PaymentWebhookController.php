<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PickupSlot;
use App\Notifications\OrderNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'transaction_id' => ['nullable', 'string'],
            'payment_type' => ['nullable', 'string'],
            'fraud_status' => ['nullable', 'string'],
        ]);

        $serverKey = (string) config('services.midtrans.server_key');
        $expectedSignature = hash('sha512',
            $payload['order_id'].$payload['status_code'].(string) $payload['gross_amount'].$serverKey
        );

        if (! hash_equals($expectedSignature, $payload['signature_key'])) {
            Log::warning('Midtrans webhook signature mismatch.', ['order_id' => $payload['order_id']]);

            return response('', 403);
        }

        $eventKey = hash('sha512', implode('|', [
            $payload['order_id'],
            $payload['status_code'],
            $payload['gross_amount'],
            $payload['transaction_id'] ?? '',
            $payload['transaction_status'],
        ]));
        if (DB::table('midtrans_webhook_events')->where('event_key', $eventKey)->exists()) {
            return response('', 200);
        }
        $order = Order::query()
            ->where('midtrans_order_id', $payload['order_id'])
            ->first();

        if (! $order) {
            return response('', 404);
        }

        DB::table('midtrans_webhook_events')->insert([
            'event_key' => $eventKey,
            'order_id' => $payload['order_id'],
            'transaction_status' => $payload['transaction_status'],
            'processed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $transactionStatus = $payload['transaction_status'];

        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            $order->payment_status = 'paid';
            $order->status = 'processing';
            $order->paid_at = now();
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $order->payment_status = 'failed';
            $order->status = 'cancelled';
        } else {
            $order->payment_status = 'pending';
            $order->status = 'awaiting_payment';
        }

        $order->midtrans_transaction_id = $payload['transaction_id'] ?? null;
        $order->payment_type = $payload['payment_type'] ?? null;
        $order->fraud_status = $payload['fraud_status'] ?? null;
        $order->save();
        $order->statusLogs()->create([
            'status' => $order->status,
            'notes' => 'Midtrans webhook: '.$transactionStatus,
        ]);

        $order->loadMissing(['user', 'restaurant.owner']);

        if ($order->payment_status === 'paid') {
            $order->couponUsage()->where('status', 'pending')->update(['status' => 'used']);
            $order->user->notify(new OrderNotification(
                (string) __('Pembayaran dikonfirmasi'),
                (string) __('Pembayaran pesanan :order telah dikonfirmasi. Restoran akan menyiapkan pesananmu.', [
                    'order' => $order->order_number,
                ]),
                route('orders.show', $order->order_number),
                'payment',
            ));
            if ($order->restaurant->owner) {
                $order->restaurant->owner->notify(new OrderNotification(
                    (string) __('Pesanan baru dibayar'),
                    (string) __('Pesanan :order dari :buyer telah dibayar.', [
                        'order' => $order->order_number,
                        'buyer' => $order->buyer_name,
                    ]),
                    route('seller.orders.index'),
                    'new_order',
                ));
            } else {
                Log::warning('Paid order restaurant has no owner; seller notification skipped.', [
                    'order_id' => $order->id,
                    'restaurant_id' => $order->restaurant_id,
                ]);
            }
        } elseif ($order->payment_status === 'failed') {
            if ($order->pickup_slot_id) {
                PickupSlot::query()->whereKey($order->pickup_slot_id)->where('booked_count', '>', 0)->decrement('booked_count');
            }
            $order->couponUsage()->where('status', 'pending')->delete();
            foreach ($order->items()->whereNotNull('menu_item_id')->get() as $item) {
                MenuItem::query()
                    ->whereKey($item->menu_item_id)
                    ->whereNotNull('stock')
                    ->increment('stock', $item->quantity);
            }
            $order->user->notify(new OrderNotification(
                (string) __('Pembayaran gagal'),
                (string) __('Pembayaran pesanan :order tidak berhasil. Silakan coba lagi.', [
                    'order' => $order->order_number,
                ]),
                route('orders.show', $order->order_number),
                'payment',
            ));
        }

        return response('', 200);
    }
}
