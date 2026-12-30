<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()
            ->with('restaurant')
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $order = $request->user()->orders()
            ->with(['restaurant', 'items', 'review', 'statusLogs.changer', 'refundRequest'])
            ->whereKey($order->getKey())
            ->firstOrFail();

        return view('orders.show', [
            'order' => $order,
        ]);
    }
}
