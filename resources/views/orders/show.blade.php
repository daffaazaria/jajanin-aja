@extends('layouts.app')

@section('title', __('Pesanan :order', ['order' => $order->order_number]))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('restaurants.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#68756a] hover:text-[#d96a34]">
            <span aria-hidden="true">←</span> {{ __('Kembali ke restoran') }}
        </a>

        <div class="mt-6 rounded-[2rem] border border-[#eeeae1] bg-white p-6 sm:p-9">
            <div class="flex flex-wrap items-start justify-between gap-5">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Pesanan berhasil dibuat') }}</p>
                    <h1 class="mt-2 text-2xl font-black text-[#263b2c] sm:text-3xl">
                        @if ($order->payment_status !== 'paid')
                            {{ __('Menunggu pembayaran') }}
                        @else
                            {{ match ($order->status) {
                                'processing' => __('Pesanan sedang diproses'),
                                'preparing' => __('Pesanan sedang disiapkan'),
                                'ready_for_pickup' => __('Pesanan siap diambil'),
                                'completed' => __('Selesai'),
                                default => __('Pembayaran berhasil'),
                            } }}
                        @endif
                    </h1>
                    <p class="mt-2 text-sm text-[#788278]">{{ __('Nomor pesanan:') }} <span class="font-bold text-[#405143]">{{ $order->order_number }}</span></p>
                </div>
                <span class="rounded-full px-4 py-2 text-sm font-bold {{ $order->payment_status === 'paid' ? 'bg-[#e7f2e4] text-[#456640]' : 'bg-amber-50 text-amber-800' }}">
                    {{ $order->payment_status === 'paid' ? __('Sudah dibayar') : __('Belum dibayar') }}
                </span>
            </div>

            <div class="mt-6 rounded-xl bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900">
                @if ($order->payment_status === 'paid')
                    {{ __('Pembayaran terkonfirmasi. Pesanan sedang diproses restoran.') }}
                @else
                    {{ __('Pesanan akan diteruskan ke penjual setelah pembayaran terkonfirmasi oleh Midtrans.') }}
                @endif
            </div>
            @if ($order->payment_status === 'pending' && $order->midtrans_redirect_url)
                <a href="{{ $order->midtrans_redirect_url }}" class="mt-4 inline-flex rounded-xl bg-[#d96a34] px-5 py-3 text-sm font-bold text-white hover:bg-[#c65a28]">
                    {{ __('Lanjutkan pembayaran') }}
                </a>
            @endif

            <div class="mt-7 border-b border-[#eeeae1] pb-5">
                <h2 class="font-black text-[#263b2c]">{{ $order->restaurant->name }}</h2>
                <p class="mt-1 text-sm text-[#788278]">{{ $order->restaurant->address }}</p>
                <p class="mt-2 text-sm text-[#657361]">
                    {{ $order->restaurant->pickup_instructions ?: __('Pesanan diambil langsung di restoran setelah pembayaran dikonfirmasi.') }}
                </p>
                @if ($order->notes)
                    <div class="mt-4 rounded-xl bg-[#f7f8f5] px-4 py-3">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#788278]">{{ __('Catatan untuk resto') }}</p>
                        <p class="mt-1 whitespace-pre-wrap text-sm leading-6 text-[#405143]">{{ $order->notes }}</p>
                    </div>
                @endif
            </div>

            <div class="grid gap-4 py-5">
                @foreach ($order->items as $item)
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-[#263b2c]">{{ $item->item_name }}</h3>
                            <p class="mt-1 text-sm text-[#788278]">
                                {{ $item->quantity }} × Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}
                            </p>
                        </div>
                        <p class="shrink-0 font-bold text-[#263b2c]">
                            Rp{{ number_format((float) $item->line_total, 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-between border-t border-[#eeeae1] pt-5">
                <span class="font-bold text-[#263b2c]">{{ __('Total pesanan') }}</span>
                <span class="text-lg font-black text-[#d96a34]">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</span>
            </div>
            <a href="{{ route('orders.chat', $order->order_number) }}" class="mt-6 inline-flex rounded-xl border border-[#ddd9cf] px-5 py-3 text-sm font-bold text-[#405143]">
                {{ __('Chat dengan pemilik resto') }}
            </a>
        </div>
    </section>
@endsection
