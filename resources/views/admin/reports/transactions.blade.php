@extends('layouts.app')

@section('title', __('Laporan Transaksi'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Area admin') }}</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Laporan Transaksi') }}</h1>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.reports.transactions') }}" class="mt-6 flex flex-wrap items-end gap-3">
            <div class="grid gap-1">
                <label class="text-xs font-bold text-[#849085]">{{ __('Dari') }}</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="rounded-xl border border-[#eeeae1] px-3 py-2 text-sm">
            </div>
            <div class="grid gap-1">
                <label class="text-xs font-bold text-[#849085]">{{ __('Sampai') }}</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="rounded-xl border border-[#eeeae1] px-3 py-2 text-sm">
            </div>
            <div class="grid gap-1">
                <label class="text-xs font-bold text-[#849085]">{{ __('Status') }}</label>
                <select name="status" class="rounded-xl border border-[#eeeae1] px-3 py-2 text-sm">
                    @foreach (['all' => 'Semua', 'paid' => 'Paid', 'pending' => 'Pending', 'cancelled' => 'Cancelled'] as $val => $label)
                        <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-1">
                <label class="text-xs font-bold text-[#849085]">{{ __('Status bayar') }}</label>
                <select name="payment_status" class="rounded-xl border border-[#eeeae1] px-3 py-2 text-sm">
                    @foreach (['all' => 'Semua', 'paid' => 'Paid', 'pending' => 'Pending', 'refunded' => 'Refunded'] as $val => $label)
                        <option value="{{ $val }}" @selected($filters['payment_status'] === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-2.5 text-sm font-bold text-white">{{ __('Filter') }}</button>
            <a href="{{ route('admin.reports.transactions.export', $filters) }}" class="rounded-xl border border-[#263b2c] px-5 py-2.5 text-sm font-bold text-[#263b2c]">{{ __('Export CSV') }}</a>
        </form>

        {{-- Stats --}}
        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                <p class="text-xs font-bold text-[#849085]">{{ __('Total pesanan') }}</p>
                <p class="mt-2 text-2xl font-black">{{ number_format($stats->total_orders) }}</p>
            </div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                <p class="text-xs font-bold text-[#849085]">{{ __('Gross revenue') }}</p>
                <p class="mt-2 text-2xl font-black">Rp{{ number_format($stats->gross_revenue ?? 0, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                <p class="text-xs font-bold text-[#849085]">{{ __('Total refund') }}</p>
                <p class="mt-2 text-2xl font-black text-red-600">Rp{{ number_format($refundedAmount, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                <p class="text-xs font-bold text-[#849085]">{{ __('Net revenue') }}</p>
                <p class="mt-2 text-2xl font-black">Rp{{ number_format(($stats->gross_revenue ?? 0) - $refundedAmount, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                <p class="text-xs font-bold text-[#849085]">{{ __('Dibayar') }}</p>
                <p class="mt-2 text-2xl font-black">{{ number_format($stats->paid_count ?? 0) }}</p>
            </div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                <p class="text-xs font-bold text-[#849085]">{{ __('Dibatalkan') }}</p>
                <p class="mt-2 text-2xl font-black">{{ number_format($stats->cancelled_count ?? 0) }}</p>
            </div>
        </div>

        {{-- Table --}}
        <div class="mt-6 overflow-x-auto rounded-2xl border border-[#eeeae1] bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-[#eeeae1] bg-[#f8f7f2]">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold text-[#263b2c]">{{ __('No. Pesanan') }}</th>
                        <th class="px-4 py-3 text-left font-bold text-[#263b2c]">{{ __('Tanggal') }}</th>
                        <th class="px-4 py-3 text-left font-bold text-[#263b2c]">{{ __('Pembeli') }}</th>
                        <th class="px-4 py-3 text-left font-bold text-[#263b2c]">{{ __('Restoran') }}</th>
                        <th class="px-4 py-3 text-left font-bold text-[#263b2c]">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right font-bold text-[#263b2c]">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eeeae1]">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-[#f8f7f2]">
                            <td class="px-4 py-3 font-mono text-xs">{{ $order->order_number }}</td>
                            <td class="px-4 py-3 text-[#849085]">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $order->buyer_name }}</td>
                            <td class="px-4 py-3">{{ $order->restaurant?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-bold
                                    {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-800' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                    {{ $order->payment_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-[#849085]">{{ __('Tidak ada transaksi pada periode ini.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    </section>
@endsection
