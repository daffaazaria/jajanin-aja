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
            @if ($order->estimated_pickup_at)
                <div class="mt-4 rounded-xl bg-[#e7f2e4] px-4 py-3 text-sm font-bold text-[#456640]">
                    {{ __('Estimasi siap/ambil: :time', ['time' => $order->estimated_pickup_at->format('d M Y, H:i')]) }}
                </div>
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
            @if ($order->status === 'completed')
                <form method="POST" action="{{ route('orders.reorder', $order->order_number) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="rounded-xl bg-[#e77a42] px-5 py-3 text-sm font-bold text-white">{{ __('Pesan lagi') }}</button>
                </form>
            @endif
            @if (in_array($order->status, ['awaiting_payment', 'processing'], true))
                <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}" class="mt-4 rounded-2xl border border-red-100 bg-red-50 p-5">
                    @csrf
                    <label for="cancel-reason" class="text-sm font-bold text-red-900">{{ __('Alasan pembatalan') }}</label>
                    <textarea id="cancel-reason" name="reason" rows="3" maxlength="500" required class="mt-2 w-full rounded-xl border-red-200 px-4 py-3 text-sm"></textarea>
                    <button type="submit" class="mt-3 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white">{{ __('Batalkan pesanan') }}</button>
                </form>
            @endif

            <div class="mt-7">
                <h2 class="font-black text-[#263b2c]">{{ __('Timeline pesanan') }}</h2>
                <div class="mt-4 grid gap-3">
                    @forelse ($order->statusLogs as $log)
                        <div class="rounded-xl bg-[#f7f8f5] px-4 py-3">
                            <p class="text-sm font-bold text-[#405143]">{{ __(str_replace('_', ' ', ucfirst($log->status))) }}</p>
                            <p class="mt-1 text-xs text-[#849085]">{{ $log->created_at->format('d M Y, H:i') }} · {{ $log->changer?->name ?? __('Sistem') }}</p>
                            @if ($log->notes)<p class="mt-1 text-xs text-[#788278]">{{ $log->notes }}</p>@endif
                        </div>
                    @empty
                        <p class="text-sm text-[#788278]">{{ __('Belum ada timeline.') }}</p>
                    @endforelse
                </div>
            </div>

            @if ($order->payment_status === 'paid' && $order->status === 'completed')
                @if ($order->review)
                    <div class="mt-7 rounded-2xl bg-[#f7f8f5] p-5">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#788278]">{{ __('Ulasanmu') }}</p>
                        <p class="mt-2 text-lg font-black text-[#d96a34]">{{ str_repeat('★', $order->review->rating) }}{{ str_repeat('☆', 5 - $order->review->rating) }}</p>
                        @if ($order->review->comment)
                            <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-[#405143]">{{ $order->review->comment }}</p>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('orders.review.store', $order->order_number) }}" class="mt-7 rounded-2xl border border-[#eeeae1] bg-[#fffdf8] p-5">
                        @csrf
                        <h2 class="font-black text-[#263b2c]">{{ __('Beri penilaian restoran') }}</h2>
                        <p class="mt-1 text-sm text-[#788278]">{{ __('Bagaimana pengalaman pesan dan ambil di restoran ini?') }}</p>
                        <label for="rating" class="mt-4 block text-sm font-bold text-[#405143]">{{ __('Penilaian') }}</label>
                        <select id="rating" name="rating" required class="mt-2 rounded-xl border-[#ddd9cf] px-4 py-3 text-sm">
                            <option value="">—</option>
                            @for ($rating = 1; $rating <= 5; $rating++)
                                <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} {{ __('bintang') }}</option>
                            @endfor
                        </select>
                        @error('rating')<p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                        <label for="comment" class="mt-4 block text-sm font-bold text-[#405143]">{{ __('Ulasan') }} ({{ __('opsional') }})</label>
                        <textarea id="comment" name="comment" rows="4" maxlength="1000" class="mt-2 w-full rounded-xl border-[#ddd9cf] px-4 py-3 text-sm" placeholder="{{ __('Ceritakan pengalamanmu...') }}">{{ old('comment') }}</textarea>
                        @error('comment')<p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                        <button type="submit" class="mt-4 rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Kirim ulasan') }}</button>
                    </form>
                @endif
            @endif
        </div>
    </section>
@endsection
