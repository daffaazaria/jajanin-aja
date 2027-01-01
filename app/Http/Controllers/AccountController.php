<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function export(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'orders.items',
            'orders.review',
            'orders.messages',
            'favoriteMenuItems',
            'favoriteRestaurants',
            'restaurantReviews',
        ]);

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'created_at' => $user->created_at,
            ],
            'orders' => $user->orders,
            'favorite_menu_items' => $user->favoriteMenuItems,
            'favorite_restaurants' => $user->favoriteRestaurants,
            'reviews' => $user->restaurantReviews,
        ], 200, [
            'Content-Disposition' => 'attachment; filename="jajanin-aja-account-export.json"',
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user): void {
            // Deactivate any restaurants owned by this seller so they no longer
            // appear in search results after the owner account is gone.
            $user->restaurants()->update([
                'is_active' => false,
                'is_open' => false,
            ]);

            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            // Hard-delete the user. The DB foreign-key constraints will:
            //   - Nullify  : order_messages.sender_id, restaurant_reviews.user_id,
            //                refund_requests.user_id (preserves financial/review records)
            //   - Cascade  : push_subscriptions, notification_preferences, carts,
            //                favorites, order_chat_reads, coupon_usages (safe to remove)
            $user->delete();
        });

        return redirect()->route('restaurants.index')
            ->with('status', __('Akun berhasil dihapus.'));
    }
}
