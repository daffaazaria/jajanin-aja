<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'open_only' => ['nullable', 'boolean'],
            'rating_min' => ['nullable', 'numeric', 'between:1,5'],
            'sort' => ['nullable', 'in:rating,price_low,open,distance'],
        ]);

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $history = session()->get('search_history', []);
            array_unshift($history, $search);
            session()->put('search_history', array_slice(array_values(array_unique($history)), 0, 10));
        }

        $restaurants = Restaurant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->withCount([
                'menuItems as available_menu_items_count' => fn (Builder $query) => $query->where('is_available', true),
            ])
            ->withCount('reviews')
            ->withAvg('reviews as average_rating', 'rating')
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
            ->when(isset($filters['open_only']) && $filters['open_only'], fn (Builder $query) => $query->where('is_open', true))
            ->when(isset($filters['rating_min']), fn (Builder $query) => $query
                ->havingRaw('average_rating >= ?', [(float) $filters['rating_min']]))
            ->when(isset($filters['min_price']) || isset($filters['max_price']), function (Builder $query) use ($filters): void {
                $query->whereHas('menuItems', function (Builder $menuQuery) use ($filters): void {
                    $menuQuery->where('is_available', true)
                        ->when(isset($filters['min_price']), fn (Builder $q) => $q->where('price', '>=', (float) $filters['min_price']))
                        ->when(isset($filters['max_price']), fn (Builder $q) => $q->where('price', '<=', (float) $filters['max_price']));
                });
            })
            ->when(isset($filters['lat'], $filters['lng']), function (Builder $query) use ($filters): void {
                $latitude = (float) $filters['lat'];
                $longitude = (float) $filters['lng'];
                if (DB::getDriverName() === 'sqlite') {
                    $query->selectRaw('restaurants.*, 0 as distance_km')->orderBy('name');
                } else {
                    $query->selectRaw(
                        'restaurants.*, (6371 * 2 * asin(sqrt(
                            pow(sin((? - latitude) * 3.141592653589793 / 180 / 2), 2)
                            + cos(latitude * 3.141592653589793 / 180)
                            * cos(? * 3.141592653589793 / 180)
                            * pow(sin((? - longitude) * 3.141592653589793 / 180 / 2), 2)
                        )) ) as distance_km',
                        [$latitude, $latitude, $longitude],
                    )->orderBy('distance_km');
                }
            })
            ->when(! isset($filters['lat'], $filters['lng']) && ($filters['sort'] ?? null) === 'rating', fn (Builder $query) => $query->orderByDesc('average_rating'))
            ->when(! isset($filters['lat'], $filters['lng']) && ($filters['sort'] ?? null) === 'open', fn (Builder $query) => $query->orderByDesc('is_open')->orderBy('name'))
            ->when(! isset($filters['lat'], $filters['lng']) && ($filters['sort'] ?? null) === 'price_low', fn (Builder $query) => $query
                ->orderByRaw('(select min(price) from menu_items where menu_items.restaurant_id = restaurants.id and is_available = 1) asc'))
            ->when(! isset($filters['lat'], $filters['lng']) && ! isset($filters['sort']), fn (Builder $query) => $query
                ->orderByDesc('is_open')
                ->orderBy('name'))
            ->paginate(9)
            ->withQueryString();

        return view('restaurants.index', [
            'restaurants' => $restaurants,
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => $filters,
            'searchHistory' => session()->get('search_history', []),
            'recommendedRestaurants' => Restaurant::query()
                ->where('is_active', true)
                ->where('is_suspended', false)
                ->withCount('reviews')
                ->orderByDesc('reviews_count')
                ->limit(3)
                ->get(),
        ]);
    }

    public function show(Request $request, Restaurant $restaurant): View
    {
        abort_unless($restaurant->is_active && ! $restaurant->is_suspended, 404);
        $recent = session()->get('recent_restaurants', []);
        array_unshift($recent, $restaurant->slug);
        session()->put('recent_restaurants', array_slice(array_values(array_unique($recent)), 0, 10));

        if ($request->user()?->hasRole('buyer')) {
            $restaurant->setAttribute(
                'is_favorited',
                $request->user()->favoriteRestaurants()->whereKey($restaurant->getKey())->exists(),
            );
        }

        $restaurant->loadCount('reviews')->loadAvg('reviews', 'rating');
        $reviews = $restaurant->reviews()
            ->where('moderation_status', 'visible')
            ->with('user')
            ->latest()
            ->limit(10)
            ->get();

        $menuItemsQuery = $restaurant->menuItems()
            ->where('is_available', true)
            ->with(['category', 'options' => fn ($query) => $query->where('is_available', true)])
            ->where(fn (Builder $query) => $query->whereNull('stock')->orWhere('stock', '>', 0))
            ->withSum('orderItems as sold_quantity', 'quantity')
            ->withCount('orderItems')
            ->orderByDesc('sold_quantity')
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
            'reviews' => $reviews,
        ]);
    }
}
