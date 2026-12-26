@extends('layouts.app')

@section('title', __('Riwayat Pesanan'))

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="mb-8">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Akun pembeli') }}</p>
            <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Riwayat Pesanan') }}</h1>
            <p class="mt-2 text-sm text-[#788278]">{{ __('Pantau pembayaran, status, dan detail pesananmu.') }}</p>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-2xl border border-[#eeeae1] bg-white px-6 py-12 text-center">
                <h2 class="text-lg font-black text-[#263b2c]">{{ __('Belum ada pesanan') }}</h2>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Pesanan yang kamu buat akan muncul di sini.') }}</p>
                <a href="{{ route('restaurants.index') }}" class="mt-5 inline-flex rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">
                    {{ __('Cari restoran') }}
                </a>
            </div>
        @else
            <div class="grid gap-4">
                @foreach ($orders as $order)
                    @php
                        $statusLabel = match ($order->status) {
                            'awaiting_payment' => __('Menunggu pembayaran'),
                            'processing' => __('Pesanan diterima'),
                            'preparing' => __('Sedang disiapkan'),
                            'ready_for_pickup' => __('Siap diambil'),
                            'completed' => __('Selesai'),
                            'cancelled' => __('Dibatalkan'),
                            default => __('Status pesanan diperbarui'),
                        };
                        $statusClasses = match ($order->status) {
                            'awaiting_payment' => 'bg-amber-50 text-amber-800',
                            'cancelled' => 'bg-red-50 text-red-700',
                            'completed' => 'bg-[#e7f2e4] text-[#456640]',
                            default => 'bg-[#edf2e9] text-[#405143]',
                        };
                    @endphp

                    <article class="rounded-2xl border border-[#eeeae1] bg-white p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-[#849085]">
                                    {{ $order->created_at->format('d M Y, H:i') }} · {{ $order->order_number }}
                                </p>
                                <h2 class="mt-2 text-lg font-black text-[#263b2c]">{{ $order->restaurant->name }}</h2>
                                <p class="mt-1 text-sm text-[#788278]">{{ __(':count menu', ['count' => $order->items_count]) }}</p>
                            </div>
                            <span class="rounded-full px-3 py-2 text-xs font-bold {{ $statusClasses }}">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-[#eeeae1] pt-4">
                            <p class="text-sm text-[#657361]">
                                {{ __('Total') }}
                                <span class="ml-1 font-black text-[#d96a34]">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</span>
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('orders.chat', $order->order_number) }}" class="rounded-xl border border-[#ddd9cf] px-4 py-2.5 text-sm font-bold text-[#405143] hover:border-[#d96a34]">
                                    {{ __('Chat resto') }}
                                </a>
                                <a href="{{ route('orders.show', $order->order_number) }}" class="rounded-xl bg-[#263b2c] px-4 py-2.5 text-sm font-bold text-white">
                                    {{ __('Lihat detail') }}
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-7">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
