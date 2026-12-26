<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderMessage;
use Illuminate\Http\JsonResponse;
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
            ->with('status', __('Pesan terkirim.'));
    }

    public function messages(Request $request, Order $order): JsonResponse
    {
        $order = $this->orderForParticipant($request, $order);
        $validated = $request->validate([
            'after' => ['sometimes', 'integer', 'min:0'],
        ]);

        $messages = $order->messages()
            ->with('sender:id,name')
            ->where('id', '>', $validated['after'] ?? 0)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(static fn (OrderMessage $message): array => [
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'sender_name' => $message->sender->name,
                'body' => $message->body,
                'created_at' => $message->created_at->format('d M, H:i'),
            ]);

        return response()->json([
            'messages' => $messages,
        ]);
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
