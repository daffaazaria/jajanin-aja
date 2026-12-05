<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $restaurants = $request->user()->restaurants()
            ->withCount(['menuItems as available_menu_items_count' => fn ($query) => $query
                ->where('is_available', true)])
            ->orderBy('name')
            ->get();

        return view('dashboards.seller', [
            'restaurants' => $restaurants,
        ]);
    }
}
