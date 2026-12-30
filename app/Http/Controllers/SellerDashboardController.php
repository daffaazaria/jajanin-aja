<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SellerDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $restaurants = $request->user()->restaurants()
            ->withCount(['menuItems as available_menu_items_count' => fn ($query) => $query
                ->where('is_available', true)])
            ->orderBy('name')
            ->get();
        $analytics = [];
        foreach ($restaurants as $restaurant) {
            $paidOrders = DB::table('orders')
                ->where('restaurant_id', $restaurant->id)
                ->where('payment_status', 'paid')
                ->get();
            $completedOrders = $paidOrders->where('status', 'completed');
            $processingMinutes = $completedOrders
                ->filter(fn ($order) => $order->paid_at)
                ->map(fn ($order) => now()->parse($order->updated_at)->diffInMinutes(now()->parse($order->paid_at)))
                ->average();
            $bestSeller = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.restaurant_id', $restaurant->id)
                ->where('orders.payment_status', 'paid')
                ->select('order_items.item_name', DB::raw('sum(order_items.quantity) as sold'))
                ->groupBy('order_items.item_name')
                ->orderByDesc('sold')
                ->first();
            $analytics[$restaurant->id] = [
                'today_revenue' => (float) $paidOrders->where('paid_at', '>=', today()->toDateString())->sum('total'),
                'month_revenue' => (float) $paidOrders->where('paid_at', '>=', now()->startOfMonth()->toDateTimeString())->sum('total'),
                'cancelled' => DB::table('orders')->where('restaurant_id', $restaurant->id)->where('status', 'cancelled')->count(),
                'average_rating' => (float) DB::table('restaurant_reviews')->where('restaurant_id', $restaurant->id)->avg('rating'),
                'processing_minutes' => $processingMinutes ? (int) round($processingMinutes) : null,
                'best_seller' => $bestSeller?->item_name,
                'best_seller_sold' => (int) ($bestSeller?->sold ?? 0),
            ];
        }

        return view('dashboards.seller', [
            'restaurants' => $restaurants,
            'analytics' => $analytics,
        ]);
    }
}
