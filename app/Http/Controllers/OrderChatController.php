<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderChatController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $order = $this->orderForParticipant($request, $order);
        $order->load(['restaurant', 'messages.sender']);

        return view('orders.chat', [
            'order' => $order,
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $order = $this->orderForParticipant($request, $order);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $order->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        return to_route('orders.chat', $order->order_number)
            ->with('status', 'Pesan terkirim.');
    }

    private function orderForParticipant(Request $request, Order $order): Order
    {
        $user = $request->user();
        $isBuyer = (int) $order->user_id === (int) $user->id;
        $isRestaurantOwner = (int) $order->restaurant()->value('owner_id') === (int) $user->id;

        abort_unless($isBuyer || $isRestaurantOwner, 404);

        return $order;
    }
}
