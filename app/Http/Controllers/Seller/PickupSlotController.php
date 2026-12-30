<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PickupSlotController extends Controller
{
    public function index(Request $request, Restaurant $restaurant): View
    {
        $restaurant = $this->owned($request, $restaurant);

        return view('seller.pickup-slots.index', [
            'restaurant' => $restaurant,
            'slots' => $restaurant->pickupSlots()->where('date', '>=', today())->orderBy('date')->orderBy('start_time')->get(),
        ]);
    }

    public function store(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant = $this->owned($request, $restaurant);
        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        $restaurant->pickupSlots()->create($validated);

        return back()->with('status', __('Slot pickup ditambahkan.'));
    }

    private function owned(Request $request, Restaurant $restaurant): Restaurant
    {
        return Restaurant::query()
            ->whereKey($restaurant->getKey())
            ->whereBelongsTo($request->user(), 'owner')
            ->where('is_active', true)
            ->firstOrFail();
    }
}
