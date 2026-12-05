<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Order;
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
            $payload['order_id'].$payload['status_code'].number_format((float) $payload['gross_amount'], 2, '.', '').$serverKey
        );

        if (! hash_equals($expectedSignature, $payload['signature_key'])) {
            Log::warning('Midtrans webhook signature mismatch.', ['order_id' => $payload['order_id']]);

            return response('', 403);
        }

        $order = Order::query()
            ->where('midtrans_order_id', $payload['order_id'])
            ->first();

        if (! $order) {
            return response('', 404);
        }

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

        return response('', 200);
    }
}
