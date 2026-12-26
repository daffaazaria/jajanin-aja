<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RestaurantApprovalController extends Controller
{
    public function index(): View
    {
        return view('admin.restaurants.index', [
            'restaurants' => Restaurant::query()
                ->where('is_active', false)
                ->with('owner')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function update(Restaurant $restaurant): RedirectResponse
    {
        abort_if($restaurant->is_active, 404);

        $restaurant->update([
            'is_active' => true,
            'is_open' => false,
        ]);

        return to_route('admin.restaurants.index')
            ->with('status', __('Restoran disetujui dan dapat mulai mengelola menunya.'));
    }
}
