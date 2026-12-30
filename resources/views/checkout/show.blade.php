@extends('layouts.app')

@section('title', __('Checkout'))

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#68756a] hover:text-[#d96a34]">
            <span aria-hidden="true">←</span> {{ __('Kembali ke keranjang') }}
        </a>

        <div class="mt-6">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Langkah berikutnya') }}</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-[#263b2c]">{{ __('Periksa pesananmu') }}</h1>
        </div>

        <div class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-900" role="note">
            {{ __('Setelah menekan tombol bayar, kamu akan diarahkan ke halaman aman Midtrans untuk menyelesaikan pembayaran.') }}
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
            @csrf
            <section class="rounded-2xl border border-[#eeeae1] bg-white p-5 sm:p-7">
                <div class="border-b border-[#eeeae1] pb-5">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#df7844]">{{ __('Pickup di restoran') }}</p>
                    <h2 class="mt-2 text-xl font-black text-[#263b2c]">{{ $cart->restaurant->name }}</h2>
                    <p class="mt-1 text-sm text-[#788278]">{{ $cart->restaurant->address }}</p>
                    <p class="mt-3 text-sm leading-6 text-[#657361]">
                        {{ $cart->restaurant->pickup_instructions ?: __('Pesanan diambil langsung di restoran.') }}
                    </p>
                </div>

                <div class="grid gap-4 pt-5">
                    @foreach ($cart->items as $item)
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-[#263b2c]">{{ $item->menuItem->name }}</h3>
                                <p class="mt-1 text-sm text-[#788278]">
                                    {{ $item->quantity }} × Rp{{ number_format((float) $item->menuItem->price, 0, ',', '.') }}
                                </p>
                            </div>
                            <p class="shrink-0 font-bold text-[#263b2c]">
                                Rp{{ number_format((float) $item->menuItem->price * $item->quantity, 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 border-t border-[#eeeae1] pt-5">
                    <label for="notes" class="text-sm font-bold text-[#263b2c]">{{ __('Catatan untuk resto') }} <span class="font-normal text-[#788278]">{{ __('(opsional)') }}</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="{{ __('Contoh: tidak pedas, sambal dipisah') }}"
                        class="mt-2 w-full rounded-xl border-[#ddd9cf] px-4 py-3 text-sm focus:border-[#d96a34] focus:ring-[#d96a34]">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-[#788278]">{{ __('Maksimal 500 karakter.') }}</p>
                </div>
                @if ($pickupSlots->isNotEmpty())
                    <div class="mt-6 border-t border-[#eeeae1] pt-5">
                        <label for="pickup_slot_id" class="text-sm font-bold text-[#263b2c]">{{ __('Slot pickup') }}</label>
                        <select id="pickup_slot_id" name="pickup_slot_id" class="mt-2 w-full rounded-xl border-[#ddd9cf] px-4 py-3 text-sm">
                            <option value="">{{ __('Tanpa slot') }}</option>
                            @foreach ($pickupSlots as $slot)
                                <option value="{{ $slot->id }}" @selected(old('pickup_slot_id') == $slot->id)>
                                    {{ $slot->date->format('d M Y') }} · {{ substr($slot->start_time, 0, 5) }}-{{ substr($slot->end_time, 0, 5) }} ({{ $slot->capacity - $slot->booked_count }} {{ __('tersisa') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="mt-6 border-t border-[#eeeae1] pt-5">
                    <label for="coupon_code" class="text-sm font-bold text-[#263b2c]">{{ __('Kode promo') }}</label>
                    <input id="coupon_code" type="text" name="coupon_code" value="{{ old('coupon_code') }}" maxlength="32" placeholder="{{ __('Masukkan kode promo') }}" class="mt-2 w-full rounded-xl border-[#ddd9cf] px-4 py-3 text-sm uppercase">
                    @error('coupon_code')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </section>

            <aside class="h-fit rounded-2xl border border-[#eeeae1] bg-white p-5 sm:p-6">
                <h2 class="text-lg font-black text-[#263b2c]">{{ __('Ringkasan pembayaran') }}</h2>
                <div class="mt-5 flex justify-between gap-3 border-b border-[#eeeae1] pb-4 text-sm">
                    <span class="text-[#788278]">{{ __('Subtotal') }}</span>
                    <span class="font-bold text-[#263b2c]">Rp{{ number_format((float) $subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between gap-3 py-4">
                    <span class="font-bold text-[#263b2c]">{{ __('Total') }}</span>
                    <span class="text-lg font-black text-[#d96a34]">Rp{{ number_format((float) $subtotal, 0, ',', '.') }}</span>
                </div>
                <p class="text-xs leading-5 text-[#788278]">
                    {{ __('Tidak ada biaya pengiriman karena semua pesanan diambil langsung.') }}
                </p>
                <button type="submit" class="mt-5 w-full rounded-xl bg-[#e77a42] px-4 py-3.5 text-sm font-bold text-white hover:bg-[#d96a34]">
                    {{ __('Bayar dengan Midtrans') }}
                </button>
            </aside>
        </form>
    </section>
@endsection
