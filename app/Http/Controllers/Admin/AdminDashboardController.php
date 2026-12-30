<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantReview;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboards.admin', [
            'kpi' => [
                'users' => User::query()->count(),
                'buyers' => User::query()->where('role', 'buyer')->count(),
                'sellers' => User::query()->where('role', 'seller')->count(),
                'restaurants' => Restaurant::query()->count(),
                'active_restaurants' => Restaurant::query()->where('is_active', true)->where('is_suspended', false)->count(),
                'orders' => Order::query()->count(),
                'paid_orders' => Order::query()->where('payment_status', 'paid')->count(),
                'revenue' => (float) Order::query()->where('payment_status', 'paid')->sum('total'),
                'reviews' => RestaurantReview::query()->count(),
                'reported_reviews' => RestaurantReview::query()->where('moderation_status', 'reported')->count(),
            ],
        ]);
    }
}
