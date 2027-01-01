<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->with(['restaurant', 'user', 'items'])
            ->latest()
            ->paginate(15);

        return view('seller.orders.index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Return the count of new (processing + paid) orders since a given order ID.
     * Used by the seller sound alert polling in the browser.
     */
    public function newCount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'since_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $sinceId = (int) ($validated['since_id'] ?? 0);

        $count = Order::query()
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->where('status', 'processing')
            ->where('payment_status', 'paid')
            ->when($sinceId > 0, fn ($q) => $q->where('id', '>', $sinceId))
            ->count();

        $latestId = Order::query()
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner'))
            ->max('id') ?? 0;

        return response()->json([
            'count' => $count,
            'latest_id' => (int) $latestId,
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $order = Order::query()
            ->whereKey($order->getKey())
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', 'in:preparing,ready_for_pickup,completed'],
            'estimated_pickup_at' => ['nullable', 'date', 'after:now'],
        ]);

        if ($order->payment_status !== 'paid') {
            throw ValidationException::withMessages([
                'order' => __('Pesanan hanya dapat diproses setelah pembayaran terkonfirmasi.'),
            ]);
        }

        $nextStatuses = [
            'processing' => 'preparing',
            'preparing' => 'ready_for_pickup',
            'ready_for_pickup' => 'completed',
        ];

        if (($nextStatuses[$order->status] ?? null) !== $validated['status']) {
            throw ValidationException::withMessages([
                'status' => __('Status pesanan tidak dapat dilewati atau diubah mundur.'),
            ]);
        }

        $order->update([
            'status' => $validated['status'],
            'estimated_pickup_at' => $validated['estimated_pickup_at'] ?? $order->estimated_pickup_at,
        ]);
        $order->statusLogs()->create([
            'changed_by' => $request->user()->id,
            'status' => $validated['status'],
            'notes' => $validated['estimated_pickup_at'] ?? null,
        ]);

        $statusTitle = match ($validated['status']) {
            'preparing' => __('Pesanan sedang disiapkan'),
            'ready_for_pickup' => __('Pesanan siap diambil'),
            'completed' => __('Pesanan selesai'),
        };
        $order->user->notify(new OrderNotification(
            (string) $statusTitle,
            (string) __('Pesanan :order dari :restaurant diperbarui.', [
                'order' => $order->order_number,
                'restaurant' => $order->restaurant->name,
            ]),
            route('orders.show', $order->order_number),
            'order_status',
        ));

        return to_route('seller.orders.index')->with('status', __('Status pesanan diperbarui.'));
    }
}
