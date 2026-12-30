<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function updateImage(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant = Restaurant::query()
            ->whereKey($restaurant->getKey())
            ->whereBelongsTo($request->user(), 'owner')
            ->where('is_active', true)
            ->firstOrFail();
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        if ($restaurant->image_path) {
            Storage::disk('public')->delete($restaurant->image_path);
        }
        $restaurant->update([
            'image_path' => $request->file('image')->store('restaurant-images', 'public'),
        ]);

        return back()->with('status', __('Foto restoran diperbarui.'));
    }
}
