<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();

        return redirect()->route('restaurants.index')
            ->with('status', __('Akun berhasil dihapus.'));
    }
}
