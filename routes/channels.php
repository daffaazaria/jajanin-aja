<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('order.{orderNumber}', function (User $user, string $orderNumber): bool {
    $order = Order::query()
        ->where('order_number', $orderNumber)
        ->with('restaurant')
        ->first();

    return (bool) $order && (
        (int) $order->user_id === (int) $user->id
        || (int) $order->restaurant->owner_id === (int) $user->id
    );
});
