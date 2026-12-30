<?php

namespace App\Http\Controllers;

use App\Models\RestaurantReview;
use App\Models\User;
use App\Notifications\OrderNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewReportController extends Controller
{
    public function store(Request $request, RestaurantReview $review): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $review->reports()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['reason' => $validated['reason'], 'status' => 'pending'],
        );
        $review->update(['moderation_status' => 'reported']);
        foreach (User::query()->where('role', 'admin')->get() as $admin) {
            $admin->notify(new OrderNotification(
                (string) __('Ulasan dilaporkan'),
                (string) __('Ada laporan baru untuk ulasan restoran.'),
                route('admin.reviews.index'),
                'review_report',
            ));
        }

        return back()->with('status', __('Ulasan dilaporkan.'));
    }
}
