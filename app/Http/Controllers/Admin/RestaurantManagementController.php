<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantManagementController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return view('admin.restaurants.management', [
            'restaurants' => Restaurant::query()
                ->where('is_active', true)
                ->when($validated['q'] ?? null, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
                ->with('owner')
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => $validated,
        ]);
    }

    public function suspend(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $restaurant->forceFill([
            'is_suspended' => true,
            'is_open' => false,
            'suspended_at' => now(),
            'suspension_reason' => $validated['reason'],
        ])->save();
        $this->audit($request, 'restaurant.suspend', $restaurant, ['reason' => $validated['reason']]);

        return back()->with('status', __('Restoran disuspend.'));
    }

    public function unsuspend(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $restaurant->forceFill([
            'is_suspended' => false,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();
        $this->audit($request, 'restaurant.unsuspend', $restaurant);

        return back()->with('status', __('Restoran diaktifkan kembali.'));
    }

    private function audit(Request $request, string $action, Restaurant $restaurant, array $metadata = []): void
    {
        AdminAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => Restaurant::class,
            'subject_id' => $restaurant->id,
            'metadata' => $metadata,
        ]);
    }
}
