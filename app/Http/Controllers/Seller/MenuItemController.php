<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $validated['is_available'] = $request->boolean('is_available');
        $validated['stock'] = $validated['stock'] ?? null;
        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('menu-images', 'public');
        }
        unset($validated['image']);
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
            'stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $validated['is_available'] = $request->boolean('is_available');
        $validated['stock'] = $validated['stock'] ?? null;
        if ($request->hasFile('image')) {
            if ($menuItem->image_path) {
                Storage::disk('public')->delete($menuItem->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('menu-images', 'public');
        }
        unset($validated['image']);
        $menuItem->update($validated);

        return to_route('seller.menu-items.index')->with('status', __('Menu berhasil diperbarui.'));
    }

    public function destroy(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $this->ownedActiveMenuItem($request, $menuItem)->delete();

        return to_route('seller.menu-items.index')->with('status', __('Menu berhasil dihapus.'));
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'menu_item_ids' => ['required', 'array', 'min:1'],
            'menu_item_ids.*' => ['integer'],
            'action' => ['required', Rule::in(['available', 'unavailable', 'unlimited_stock'])],
            'stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $ownedIds = MenuItem::query()
            ->whereIn('id', $validated['menu_item_ids'])
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->pluck('id');

        if ($validated['action'] === 'available') {
            MenuItem::query()->whereIn('id', $ownedIds)->update(['is_available' => true]);
        } elseif ($validated['action'] === 'unavailable') {
            MenuItem::query()->whereIn('id', $ownedIds)->update(['is_available' => false]);
        } else {
            MenuItem::query()->whereIn('id', $ownedIds)->update(['stock' => null]);
        }

        return back()->with('status', __('Bulk menu berhasil diperbarui.'));
    }

    public function export(Request $request): StreamedResponse
    {
        $menuItems = MenuItem::query()
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->with(['restaurant', 'category'])
            ->orderBy('restaurant_id')
            ->orderBy('name')
            ->get();

        return response()->streamDownload(function () use ($menuItems): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['restaurant_id', 'name', 'description', 'price', 'category_id', 'is_available', 'stock']);
            foreach ($menuItems as $menuItem) {
                fputcsv($handle, [
                    $menuItem->restaurant_id,
                    $menuItem->name,
                    $menuItem->description,
                    $menuItem->price,
                    $menuItem->category_id,
                    $menuItem->is_available ? 1 : 0,
                    $menuItem->stock,
                ]);
            }
            fclose($handle);
        }, 'menu-export.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);
        $handle = fopen($validated['csv']->getRealPath(), 'rb');
        if (! $handle) {
            abort(422, __('CSV tidak dapat dibaca.'));
        }
        $header = fgetcsv($handle);
        $ownedRestaurantIds = $request->user()->restaurants()->where('is_active', true)->pluck('id')->all();
        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 7) {
                continue;
            }
            [$restaurantId, $name, $description, $price, $categoryId, $isAvailable, $stock] = $row;
            if (! in_array((int) $restaurantId, $ownedRestaurantIds, true) || trim($name) === '') {
                continue;
            }
            MenuItem::query()->updateOrCreate(
                ['restaurant_id' => (int) $restaurantId, 'name' => trim($name)],
                [
                    'description' => trim($description) !== '' ? trim($description) : null,
                    'price' => (float) $price,
                    'category_id' => $categoryId !== '' ? (int) $categoryId : null,
                    'is_available' => (int) $isAvailable === 1,
                    'stock' => $stock !== '' ? (int) $stock : null,
                ],
            );
            $imported++;
        }
        fclose($handle);

        return back()->with('status', __('Import selesai: :count menu diproses.', ['count' => $imported]));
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
