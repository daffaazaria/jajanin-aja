<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $search = trim($filters['q'] ?? '');

        $restaurants = Restaurant::query()
            ->where('is_active', true)
            ->withCount([
                'menuItems as available_menu_items_count' => fn (Builder $query) => $query->where('is_available', true),
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhereHas('menuItems', function (Builder $menuItems) use ($search): void {
                            $menuItems->where('is_available', true)
                                ->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(isset($filters['category']), function (Builder $query) use ($filters): void {
                $query->whereHas('menuItems', function (Builder $menuItems) use ($filters): void {
                    $menuItems->where('category_id', $filters['category'])
                        ->where('is_available', true);
                });
            })
            ->orderByDesc('is_open')
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        return view('restaurants.index', [
            'restaurants' => $restaurants,
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Restaurant $restaurant): View
    {
        abort_unless($restaurant->is_active, 404);

        $menuItemsQuery = $restaurant->menuItems()
            ->where('is_available', true)
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('name');

        if ($request->user()?->hasRole('buyer')) {
            $menuItemsQuery->withExists([
                'favoritedByUsers as is_favorited' => fn (Builder $query) => $query->whereKey($request->user()->getKey()),
            ]);
        }

        $menuItems = $menuItemsQuery->get();

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'menuItems' => $menuItems,
        ]);
    }
}
