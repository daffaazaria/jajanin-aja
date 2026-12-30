<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantFavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $restaurants = $request->user()->favoriteRestaurants()
            ->withCount([
                'menuItems as available_menu_items_count' => fn (Builder $query) => $query->where('is_available', true),
            ])
            ->orderBy('restaurants.name')
            ->paginate(9);

        return view('restaurant-favorites.index', [
            'restaurants' => $restaurants,
        ]);
    }

    public function store(Request $request, Restaurant $restaurant): RedirectResponse
    {
        abort_unless($restaurant->is_active, 404);

        $request->user()->favoriteRestaurants()->syncWithoutDetaching([$restaurant->id]);

        return back()->with('status', __('Restoran ditambahkan ke favorit.'));
    }

    public function destroy(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $request->user()->favoriteRestaurants()->detach($restaurant->id);

        return back()->with('status', __('Restoran dihapus dari favorit.'));
    }
}
