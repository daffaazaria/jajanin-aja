<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RefundRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionReportController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'in:all,paid,pending,cancelled'],
            'payment_status' => ['nullable', 'in:all,paid,pending,refunded'],
        ]);

        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $status = $validated['status'] ?? 'all';
        $paymentStatus = $validated['payment_status'] ?? 'all';

        $query = Order::query()
            ->with('restaurant:id,name')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        $orders = $query->orderByDesc('created_at')->paginate(50)->withQueryString();

        // Summary stats for the filtered period.
        $statsQuery = Order::query()
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        if ($status !== 'all') {
            $statsQuery->where('status', $status);
        }

        if ($paymentStatus !== 'all') {
            $statsQuery->where('payment_status', $paymentStatus);
        }

        $stats = $statsQuery->select([
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('SUM(CASE WHEN payment_status = "paid" THEN 1 ELSE 0 END) as paid_count'),
            DB::raw('SUM(CASE WHEN payment_status = "paid" THEN total ELSE 0 END) as gross_revenue'),
            DB::raw('SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled_count'),
            DB::raw('SUM(CASE WHEN status = "refunded" THEN 1 ELSE 0 END) as refunded_count'),
        ])->first();

        $refundedAmount = RefundRequest::query()
            ->where('status', 'approved')
            ->whereHas('order', function ($q) use ($from, $to): void {
                $q->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);
            })
            ->sum('amount');

        return view('admin.reports.transactions', [
            'orders' => $orders,
            'stats' => $stats,
            'refundedAmount' => (float) $refundedAmount,
            'filters' => [
                'from' => $from,
                'to' => $to,
                'status' => $status,
                'payment_status' => $paymentStatus,
            ],
        ]);
    }

    public function export(Request $request): Response
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'in:all,paid,pending,cancelled'],
            'payment_status' => ['nullable', 'in:all,paid,pending,refunded'],
        ]);

        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $status = $validated['status'] ?? 'all';
        $paymentStatus = $validated['payment_status'] ?? 'all';

        $query = Order::query()
            ->with('restaurant:id,name')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        $orders = $query->orderByDesc('created_at')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="transactions-'.$from.'-to-'.$to.'.csv"',
        ];

        $rows = [];
        $rows[] = implode(',', [
            'Order Number',
            'Date',
            'Buyer Name',
            'Buyer Email',
            'Restaurant',
            'Status',
            'Payment Status',
            'Subtotal',
            'Discount',
            'Total',
            'Paid At',
        ]);

        foreach ($orders as $order) {
            $rows[] = implode(',', array_map(
                fn ($v) => '"'.str_replace('"', '""', (string) $v).'"',
                [
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i:s'),
                    $order->buyer_name,
                    $order->buyer_email,
                    $order->restaurant?->name ?? '-',
                    $order->status,
                    $order->payment_status,
                    $order->subtotal,
                    $order->discount ?? 0,
                    $order->total,
                    $order->paid_at?->format('Y-m-d H:i:s') ?? '',
                ],
            ));
        }

        return response(implode("\n", $rows), 200, $headers);
    }
}
