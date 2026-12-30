<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RefundRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(): View
    {
        return view('admin.refunds.index', [
            'refunds' => RefundRequest::query()
                ->with(['order.restaurant', 'user', 'approver'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function approve(Request $request, RefundRequest $refund): RedirectResponse
    {
        if ($refund->status !== 'pending') {
            throw ValidationException::withMessages([
                'refund' => __('Permintaan refund sudah diproses.'),
            ]);
        }

        $refund->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        $refund->order->forceFill([
            'payment_status' => 'refunded',
        ])->save();

        return back()->with('status', __('Refund disetujui. Proses transfer refund melalui Midtrans.'));
    }

    public function reject(Request $request, RefundRequest $refund): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $refund->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => $validated['reason'],
        ]);

        return back()->with('status', __('Permintaan refund ditolak.'));
    }
}
