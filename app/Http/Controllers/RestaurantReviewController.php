<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RestaurantReviewController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        $order = $request->user()->orders()
            ->whereKey($order->getKey())
            ->firstOrFail();

        if ($order->payment_status !== 'paid' || $order->status !== 'completed') {
            throw ValidationException::withMessages([
                'order' => __('Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai dan dibayar.'),
            ]);
        }

        if ($order->review()->exists()) {
            throw ValidationException::withMessages([
                'review' => __('Pesanan ini sudah memiliki ulasan.'),
            ]);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $order->review()->create([
            'user_id' => $request->user()->getKey(),
            'restaurant_id' => $order->restaurant_id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'moderation_status' => 'visible',
        ]);

        return to_route('orders.show', $order->order_number)
            ->with('status', __('Ulasan berhasil dikirim. Terima kasih!'));
    }
}
