<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\MenuItemOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuItemOptionController extends Controller
{
    public function index(Request $request, MenuItem $menuItem): View
    {
        $menuItem = $this->ownedMenuItem($request, $menuItem);

        return view('seller.menu-options.index', [
            'menuItem' => $menuItem,
            'options' => $menuItem->options()->get(),
        ]);
    }

    public function store(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem = $this->ownedMenuItem($request, $menuItem);
        $validated = $request->validate([
            'type' => ['required', Rule::in(['variant', 'addon'])],
            'group_name' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'price_adjustment' => ['nullable', 'numeric', 'min:-999999.99', 'max:999999.99'],
            'is_available' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $menuItem->options()->create([
            ...$validated,
            'group_name' => $validated['type'] === 'variant' ? ($validated['group_name'] ?? 'Pilihan') : null,
            'price_adjustment' => $validated['price_adjustment'] ?? 0,
            'is_available' => $request->boolean('is_available'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('status', __('Pilihan menu berhasil ditambahkan.'));
    }

    public function update(Request $request, MenuItem $menuItem, MenuItemOption $option): RedirectResponse
    {
        $menuItem = $this->ownedMenuItem($request, $menuItem);
        abort_unless((int) $option->menu_item_id === (int) $menuItem->id, 404);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price_adjustment' => ['nullable', 'numeric', 'min:-999999.99', 'max:999999.99'],
            'is_available' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $option->update([
            ...$validated,
            'price_adjustment' => $validated['price_adjustment'] ?? 0,
            'is_available' => $request->boolean('is_available'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('status', __('Pilihan menu berhasil diperbarui.'));
    }

    public function destroy(Request $request, MenuItem $menuItem, MenuItemOption $option): RedirectResponse
    {
        $menuItem = $this->ownedMenuItem($request, $menuItem);
        abort_unless((int) $option->menu_item_id === (int) $menuItem->id, 404);
        $option->delete();

        return back()->with('status', __('Pilihan menu dihapus.'));
    }

    private function ownedMenuItem(Request $request, MenuItem $menuItem): MenuItem
    {
        return MenuItem::query()
            ->whereKey($menuItem->getKey())
            ->whereHas('restaurant', fn ($query) => $query
                ->whereBelongsTo($request->user(), 'owner')
                ->where('is_active', true))
            ->firstOrFail();
    }
}
