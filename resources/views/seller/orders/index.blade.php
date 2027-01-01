@extends('layouts.app')

@section('title', __('Pesanan restoran'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14"
        data-seller-order-alert
        data-new-order-count-url="{{ route('seller.orders.new-count') }}"
        data-latest-order-id="{{ $orders->first()?->id ?? 0 }}">
        <a href="{{ route('seller.dashboard') }}" class="text-sm font-bold text-[#d96a34]">← {{ __('Kembali ke Seller Center') }}</a>
        <div class="mt-5">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Seller Center') }}</p>
            <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Pesanan masuk') }}</h1>
        </div>

        <div class="mt-7 grid gap-5">
            @forelse ($orders as $order)
                <article class="rounded-2xl border border-[#eeeae1] bg-white p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#eeeae1] pb-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#849085]">{{ $order->restaurant->name }} · {{ $order->order_number }}</p>
                            <h2 class="mt-1 text-lg font-black text-[#263b2c]">{{ $order->buyer_name }}</h2>
                            <p class="mt-1 text-sm text-[#788278]">{{ $order->created_at->format('d M Y, H:i') }} · {{ __('Pembayaran :status', ['status' => $order->payment_status === 'paid' ? __('lunas') : __('belum lunas')]) }}</p>
                        </div>
                        <span class="rounded-full bg-[#f7f3e9] px-4 py-2 text-sm font-bold text-[#405143]">{{ __(match ($order->status) {
                            'awaiting_payment' => 'Menunggu pembayaran',
                            'processing' => 'Pesanan diterima',
                            'preparing' => 'Sedang disiapkan',
                            'ready_for_pickup' => 'Siap diambil',
                            'completed' => 'Selesai',
                            'cancelled' => 'Dibatalkan',
                            default => str_replace('_', ' ', ucfirst($order->status)),
                        }) }}</span>
                    </div>
                    <div class="grid gap-3 py-4">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between gap-4 text-sm">
                                <span class="text-[#657361]">{{ $item->quantity }} × {{ $item->item_name }}</span>
                                <span class="font-bold text-[#263b2c]">Rp{{ number_format((float) $item->line_total, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($order->notes)
                        <div class="mb-4 rounded-xl bg-[#f7f8f5] px-4 py-3">
                            <p class="text-xs font-bold uppercase tracking-wide text-[#788278]">{{ __('Catatan pembeli') }}</p>
                            <p class="mt-1 whitespace-pre-wrap text-sm leading-6 text-[#405143]">{{ $order->notes }}</p>
                        </div>
                    @endif
                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#eeeae1] pt-4">
                        <p class="font-black text-[#263b2c]">Total Rp{{ number_format((float) $order->total, 0, ',', '.') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('orders.chat', $order->order_number) }}" class="rounded-lg border border-[#ddd9cf] px-4 py-2 text-sm font-bold text-[#405143]">{{ __('Chat pembeli') }}</a>
                            @if ($order->payment_status !== 'paid')
                                <span class="rounded-lg bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800">{{ __('Menunggu pembayaran') }}</span>
                            @elseif ($order->status === 'processing')
                                <form method="POST" action="{{ route('seller.orders.reject', $order) }}" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan tolak') }}" class="rounded-lg border-[#ddd9cf] px-3 py-2 text-sm">
                                    <button class="rounded-lg border border-red-300 px-4 py-2 text-sm font-bold text-red-700">{{ __('Tolak pesanan') }}</button>
                                </form>
                                <form method="POST" action="{{ route('seller.orders.update', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="preparing">
                                    <input type="datetime-local" name="estimated_pickup_at" class="rounded-lg border-[#ddd9cf] px-3 py-2 text-sm">
                                    <button class="rounded-lg bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Mulai siapkan') }}</button>
                                </form>
                            @elseif ($order->status === 'preparing')
                                <form method="POST" action="{{ route('seller.orders.update', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="ready_for_pickup">
                                    <input type="datetime-local" name="estimated_pickup_at" value="{{ $order->estimated_pickup_at?->format('Y-m-d\\TH:i') }}" class="rounded-lg border-[#ddd9cf] px-3 py-2 text-sm">
                                    <button class="rounded-lg bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Siap diambil') }}</button>
                                </form>
                            @elseif ($order->status === 'ready_for_pickup')
                                <form method="POST" action="{{ route('seller.orders.update', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="completed">
                                    <button class="rounded-lg bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Tandai selesai') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#d8ded5] bg-white p-10 text-center text-[#788278]">
                    {{ __('Belum ada pesanan untuk restoranmu.') }}
                </div>
            @endforelse
        </div>
        <div class="mt-7">{{ $orders->links() }}</div>
    </section>
@endsection
