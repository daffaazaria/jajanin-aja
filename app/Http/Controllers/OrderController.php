<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $order = $request->user()->orders()
            ->with(['restaurant', 'items'])
            ->whereKey($order->getKey())
            ->firstOrFail();

        return view('orders.show', [
            'order' => $order,
        ]);
    }
}
