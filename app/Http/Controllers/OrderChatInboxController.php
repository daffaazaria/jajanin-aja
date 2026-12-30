<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderChatInboxController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');
        $user = $request->user();

        $orders = Order::query()
            ->whereHas('messages')
            ->when($user->hasRole('buyer'), fn (Builder $query) => $query->where('user_id', $user->id))
            ->when($user->hasRole('seller'), fn (Builder $query) => $query
                ->whereHas('restaurant', fn (Builder $restaurantQuery) => $restaurantQuery
                    ->where('owner_id', $user->id)
                    ->where('is_active', true)))
            ->with(['restaurant', 'user', 'messages' => fn ($query) => $query->latest('id')->limit(1)])
            ->withCount([
                'messages as unread_messages_count' => fn (Builder $query) => $query
                    ->where('sender_id', '!=', $user->id)
                    ->whereRaw(
                        'id > coalesce((select last_read_message_id from order_chat_reads where order_chat_reads.order_id = order_messages.order_id and order_chat_reads.user_id = ?), 0)',
                        [$user->id],
                    ),
            ])
            ->when($search !== '', function (Builder $query) use ($search, $user): void {
                $query->where(function (Builder $query) use ($search, $user): void {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('restaurant', fn (Builder $restaurantQuery) => $restaurantQuery
                            ->where('name', 'like', "%{$search}%"));

                    if ($user->hasRole('seller')) {
                        $query->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%"));
                    }
                });
            })
            ->orderByRaw('coalesce((select max(id) from order_messages where order_messages.order_id = orders.id), 0) desc')
            ->paginate(15)
            ->withQueryString();

        return view('orders.chat-inbox', [
            'orders' => $orders,
            'filters' => $validated,
        ]);
    }
}
