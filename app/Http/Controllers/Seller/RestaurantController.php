<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function updateAvailability(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant = Restaurant::query()
            ->whereKey($restaurant->getKey())
            ->whereBelongsTo($request->user(), 'owner')
            ->where('is_active', true)
            ->firstOrFail();

        $validated = $request->validate([
            'is_open' => ['required', 'boolean'],
        ]);

        $restaurant->update([
            'is_open' => $request->boolean('is_open'),
        ]);

        return to_route('seller.dashboard')->with(
            'status',
            $restaurant->is_open ? __('Restoran sekarang buka.') : __('Restoran sekarang tutup.'),
        );
    }
}
