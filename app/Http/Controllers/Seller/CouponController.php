<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $restaurants = $request->user()->restaurants()->where('is_active', true)->orderBy('name')->get();
        $coupons = Coupon::query()
            ->whereIn('restaurant_id', $restaurants->pluck('id'))
            ->with('restaurant')
            ->latest()
            ->paginate(20);

        return view('seller.coupons.index', [
            'restaurants' => $restaurants,
            'coupons' => $coupons,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $restaurantIds = $request->user()->restaurants()->where('is_active', true)->pluck('id');
        $validated = $request->validate([
            'restaurant_id' => ['required', 'integer', Rule::in($restaurantIds->all())],
            'code' => ['required', 'string', 'max:32', 'unique:coupons,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
        ]);

        Coupon::query()->create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'is_active' => true,
        ]);

        return back()->with('status', __('Promo berhasil ditambahkan.'));
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        abort_unless($request->user()->restaurants()
            ->whereKey($coupon->restaurant_id)
            ->where('is_active', true)
            ->exists(), 404);
        $coupon->delete();

        return back()->with('status', __('Promo dihapus.'));
    }
}
