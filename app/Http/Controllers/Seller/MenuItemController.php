<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $restaurantIds = $this->activeRestaurantIds($request);

        if ($restaurantIds->isEmpty()) {
            return to_route('seller.dashboard');
        }

        $menuItems = MenuItem::query()
            ->whereIn('restaurant_id', $restaurantIds)
            ->with(['restaurant', 'category'])
            ->orderBy('restaurant_id')
            ->orderBy('name')
            ->get();

        return view('seller.menu-items.index', [
            'menuItems' => $menuItems,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $restaurants = $this->activeRestaurants($request);

        if ($restaurants->isEmpty()) {
            return to_route('seller.dashboard');
        }

        return view('seller.menu-items.create', [
            'restaurants' => $restaurants,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $restaurantIds = $this->activeRestaurantIds($request);
        abort_if($restaurantIds->isEmpty(), 403);

        $validated = $request->validate([
            'restaurant_id' => ['required', 'integer', Rule::in($restaurantIds->all())],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $validated['is_available'] = $request->boolean('is_available');
        MenuItem::query()->create($validated);

        return to_route('seller.menu-items.index')->with('status', __('Menu berhasil ditambahkan.'));
    }

    public function edit(Request $request, MenuItem $menuItem): View
    {
        $menuItem = $this->ownedActiveMenuItem($request, $menuItem);

        return view('seller.menu-items.edit', [
            'menuItem' => $menuItem,
            'restaurants' => $this->activeRestaurants($request),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem = $this->ownedActiveMenuItem($request, $menuItem);
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $validated['is_available'] = $request->boolean('is_available');
        $menuItem->update($validated);

        return to_route('seller.menu-items.index')->with('status', __('Menu berhasil diperbarui.'));
    }

    public function destroy(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $this->ownedActiveMenuItem($request, $menuItem)->delete();

        return to_route('seller.menu-items.index')->with('status', __('Menu berhasil dihapus.'));
    }

    /**
     * @return Collection<int, Restaurant>
     */
    private function activeRestaurants(Request $request): Collection
    {
        return $request->user()->restaurants()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function activeRestaurantIds(Request $request): \Illuminate\Support\Collection
    {
        return $request->user()->restaurants()
            ->where('is_active', true)
            ->pluck('id');
    }

    private function ownedActiveMenuItem(Request $request, MenuItem $menuItem): MenuItem
    {
        return MenuItem::query()
            ->whereKey($menuItem->getKey())
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->firstOrFail();
    }
}
