<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuFavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $menuItems = $request->user()->favoriteMenuItems()
            ->with(['restaurant', 'category'])
            ->orderBy('menu_items.name')
            ->paginate(12);

        return view('favorites.index', [
            'menuItems' => $menuItems,
        ]);
    }

    public function store(Request $request, MenuItem $menuItem): RedirectResponse
    {
        abort_unless($menuItem->is_available && $menuItem->restaurant->is_active, 404);

        $request->user()->favoriteMenuItems()->syncWithoutDetaching([$menuItem->id]);

        return back()->with('status', __('Menu ditambahkan ke favorit.'));
    }

    public function destroy(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $request->user()->favoriteMenuItems()->detach($menuItem->id);

        return back()->with('status', __('Menu dihapus dari favorit.'));
    }
}
