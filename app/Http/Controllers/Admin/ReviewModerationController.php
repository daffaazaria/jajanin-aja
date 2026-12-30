<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\RestaurantReview;
use App\Models\ReviewReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function index(): View
    {
        return view('admin.reviews.index', [
            'reports' => ReviewReport::query()
                ->with(['review.user', 'review.restaurant', 'user'])
                ->where('status', 'pending')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function resolve(Request $request, ReviewReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:hide,keep'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $report->update([
            'status' => 'resolved',
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);
        $report->review->update([
            'moderation_status' => $validated['action'] === 'hide' ? 'hidden' : 'visible',
            'moderation_reason' => $validated['reason'] ?? null,
        ]);
        AdminAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'action' => 'review.'.$validated['action'],
            'subject_type' => RestaurantReview::class,
            'subject_id' => $report->review_id,
            'metadata' => ['reason' => $validated['reason'] ?? null],
        ]);

        return back()->with('status', __('Laporan ulasan diproses.'));
    }
}
