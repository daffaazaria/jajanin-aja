<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\RestaurantOperatingHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatingHoursController extends Controller
{
    public function index(Request $request, Restaurant $restaurant): View
    {
        $restaurant = $this->owned($request, $restaurant);

        return view('seller.operating-hours.index', [
            'restaurant' => $restaurant,
            'hours' => $restaurant->operatingHours()->orderBy('day_of_week')->get()->keyBy('day_of_week'),
        ]);
    }

    public function update(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant = $this->owned($request, $restaurant);
        $validated = $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.open_time' => ['nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['nullable', 'date_format:H:i'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
        ]);

        foreach ($validated['hours'] as $day => $hour) {
            RestaurantOperatingHour::query()->updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'day_of_week' => (int) $day],
                [
                    'open_time' => $hour['open_time'] ?? null,
                    'close_time' => $hour['close_time'] ?? null,
                    'is_closed' => (bool) ($hour['is_closed'] ?? false),
                ],
            );
        }

        return back()->with('status', __('Jam operasional diperbarui.'));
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
