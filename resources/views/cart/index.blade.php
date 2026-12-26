@extends('layouts.app')

@section('title', __('Keranjang'))

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('restaurants.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#68756a] hover:text-[#d96a34]">
            <span aria-hidden="true">←</span> {{ __('Lanjut pilih restoran') }}
        </a>

        <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Pesananmu') }}</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-[#263b2c]">{{ __('Keranjang') }}</h1>
            </div>
            @if ($cart)
                <span class="rounded-full bg-[#eaf2e7] px-4 py-2 text-sm font-bold text-[#55724f]">
                    {{ $cart->restaurant->name }}
                </span>
            @endif
        </div>

        @if (! $cart || $cart->items->isEmpty())
            <div class="mt-8 rounded-[2rem] border border-dashed border-[#d8ded5] bg-white px-6 py-16 text-center">
                <span class="text-5xl" aria-hidden="true">🧺</span>
                <h2 class="mt-4 text-xl font-black text-[#263b2c]">{{ __('Keranjangmu masih kosong') }}</h2>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Pilih menu dari restoran favoritmu untuk mulai memesan.') }}</p>
                <a href="{{ route('restaurants.index') }}" class="mt-6 inline-flex rounded-xl bg-[#e77a42] px-5 py-3 text-sm font-bold text-white hover:bg-[#d96a34]">
                    {{ __('Jelajahi restoran') }}
                </a>
            </div>
        @else
            <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="grid content-start gap-4">
                    @foreach ($cart->items as $item)
                        <article class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="font-extrabold text-[#263b2c]">{{ $item->menuItem->name }}</h2>
                                    <p class="mt-1 text-sm text-[#788278]">
                                        Rp{{ number_format((float) $item->menuItem->price, 0, ',', '.') }} {{ __('Per item') }}
                                    </p>
                                </div>
                                <p class="font-black text-[#d96a34]">
                                    Rp{{ number_format((float) $item->menuItem->price * $item->quantity, 0, ',', '.') }}
                                </p>
                            </div>

                            @if (! $item->menuItem->is_available || ! $cart->restaurant->is_active || ! $cart->restaurant->is_open)
                                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                                    {{ __('Menu atau restoran sedang tidak tersedia. Hapus item ini untuk melanjutkan.') }}
                                </p>
                            @endif
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                                @if ($item->menuItem->is_available && $cart->restaurant->is_active && $cart->restaurant->is_open)
                                    <form method="POST" action="{{ route('cart.items.update', $item) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="text-xs font-semibold text-[#68756a]" for="cart-quantity-{{ $item->id }}">{{ __('Jumlah') }}</label>
                                        <input id="cart-quantity-{{ $item->id }}" type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="20"
                                            class="w-20 rounded-lg border-[#ddd9cf] px-2 py-2 text-center text-sm focus:border-[#d96a34] focus:ring-[#d96a34]">
                                        <button type="submit" class="rounded-lg border border-[#d8ded5] px-3 py-2 text-xs font-bold text-[#405143] hover:bg-[#f7f8f5]">
                                            {{ __('Perbarui') }}
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('cart.items.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-red-600 hover:underline">{{ __('Hapus') }}</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <aside class="h-fit rounded-2xl border border-[#eeeae1] bg-white p-5">
                    <h2 class="text-lg font-black text-[#263b2c]">{{ __('Ringkasan') }}</h2>
                    <div class="mt-4 flex justify-between gap-3 border-b border-[#eeeae1] pb-4 text-sm">
                        <span class="text-[#788278]">{{ __('Subtotal') }}</span>
                        <span class="font-bold text-[#263b2c]">Rp{{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-4 text-xs leading-5 text-[#788278]">
                        {{ __('Pickup langsung di :restaurant. Pembayaran dilanjutkan di halaman checkout.', ['restaurant' => $cart->restaurant->name]) }}
                    </p>
                    @if ($cart->restaurant->is_active && $cart->restaurant->is_open && $cart->items->every(fn ($item) => $item->menuItem->is_available))
                        <a href="{{ route('checkout.show') }}" class="mt-5 block w-full rounded-xl bg-[#e77a42] px-4 py-3 text-center text-sm font-bold text-white hover:bg-[#d96a34]">
                            {{ __('Lanjut ke checkout') }}
                        </a>
                    @else
                        <p class="mt-5 rounded-xl bg-amber-50 px-4 py-3 text-center text-sm font-semibold text-amber-800">
                            {{ __('Hapus menu atau tunggu restoran buka sebelum checkout.') }}
                        </p>
                    @endif
                    <form method="POST" action="{{ route('cart.clear') }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full rounded-xl px-4 py-2 text-sm font-bold text-red-600 hover:bg-red-50">
                            {{ __('Kosongkan keranjang') }}
                        </button>
                    </form>
                </aside>
            </div>
        @endif
    </section>
@endsection
