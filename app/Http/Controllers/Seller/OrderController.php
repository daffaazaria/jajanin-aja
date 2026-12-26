<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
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

        $order->update(['status' => $validated['status']]);

        return to_route('seller.orders.index')->with('status', __('Status pesanan diperbarui.'));
    }
}
