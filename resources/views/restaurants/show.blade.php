@extends('layouts.app')

@section('title', $restaurant->name)

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-8 sm:px-8 sm:py-12">
        <a href="{{ route('restaurants.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#68756a] hover:text-[#d96a34]">
            <span aria-hidden="true">←</span> {{ __('Kembali ke restoran') }}
        </a>

        <div class="mt-6 overflow-hidden rounded-[2rem] bg-[#eaf2e7]">
            <div class="grid min-h-64 place-items-center bg-[#f3eadb]">
                <span class="text-8xl" aria-hidden="true">🥘</span>
            </div>
            <div class="bg-white px-6 py-7 sm:px-10 sm:py-9">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Restoran lokal') }}</p>
                        <h1 class="mt-2 text-3xl font-black tracking-tight text-[#263b2c] sm:text-4xl">
                            {{ $restaurant->name }}
                        </h1>
                        <p class="mt-3 leading-7 text-[#788278]">
                            {{ $restaurant->description ?: __('Pilihan menu lezat yang bisa kamu pesan dan ambil langsung.') }}
                        </p>
                    </div>
                    <span class="rounded-full px-4 py-2 text-sm font-bold {{ $restaurant->is_open ? 'bg-[#e7f2e4] text-[#4c7248]' : 'bg-[#f3f1ec] text-[#7b8179]' }}">
                        {{ $restaurant->is_open ? __('Sedang buka') : __('Sedang tutup') }}
                    </span>
                </div>
                <div class="mt-6 grid gap-4 border-t border-[#eeeae1] pt-5 text-sm sm:grid-cols-2">
                    <div>
                        <p class="font-bold text-[#3d5140]">{{ __('Alamat') }}</p>
                        <p class="mt-1 text-[#788278]">{{ $restaurant->address }}</p>
                    </div>
                    <div>
                        <p class="font-bold text-[#3d5140]">{{ __('Pengambilan') }}</p>
                        <p class="mt-1 text-[#788278]">
                            {{ $restaurant->pickup_instructions ?: __('Pesanan diambil langsung di restoran.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-6 mt-12">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Menu tersedia') }}</p>
            <h2 class="mt-2 text-2xl font-black tracking-tight text-[#263b2c]">{{ __('Pilih yang kamu suka') }}</h2>
        </div>

        @if ($menuItems->isEmpty())
            <div class="rounded-3xl border border-dashed border-[#d8ded5] bg-white px-6 py-12 text-center text-[#788278]">
                {{ __('Belum ada menu yang tersedia saat ini.') }}
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($menuItems as $menuItem)
                    <article class="flex gap-4 rounded-2xl border border-[#eeeae1] bg-white p-5">
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-[#f7f3e9] text-2xl" aria-hidden="true">🍛</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h3 class="font-extrabold text-[#263b2c]">{{ $menuItem->name }}</h3>
                                <span class="font-black text-[#d96a34]">Rp{{ number_format((float) $menuItem->price, 0, ',', '.') }}</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#849085]">
                                {{ $menuItem->category?->name ?? __('Menu lainnya') }}
                            </p>
                            @if ($menuItem->description)
                                <p class="mt-2 text-sm leading-5 text-[#788278]">{{ $menuItem->description }}</p>
                            @endif
                            @auth
                                @if (auth()->user()->hasRole('buyer'))
                                    <form method="POST"
                                        action="{{ $menuItem->is_favorited ? route('favorites.destroy', $menuItem) : route('favorites.store', $menuItem) }}"
                                        class="mt-3">
                                        @csrf
                                        @if ($menuItem->is_favorited)
                                            @method('DELETE')
                                        @endif
                                        <button type="submit" class="rounded-lg border border-[#f2d5c6] px-3 py-2 text-xs font-bold text-[#c15b38] hover:bg-[#fff5ef]">
                                            {{ $menuItem->is_favorited ? __('♥ Tersimpan · Hapus favorit') : __('♡ Simpan ke favorit') }}
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="mt-3 inline-flex text-xs font-bold text-[#d96a34]">{{ __('Masuk untuk menyimpan favorit') }}</a>
                            @endauth
                            @if ($restaurant->is_open)
                                @auth
                                    @if (auth()->user()->hasRole('buyer'))
                                        <form method="POST" action="{{ route('cart.items.store', $menuItem) }}" class="mt-4 flex items-center gap-2">
                                            @csrf
                                            <label class="sr-only" for="quantity-{{ $menuItem->id }}">{{ __('Jumlah :name', ['name' => $menuItem->name]) }}</label>
                                            <input id="quantity-{{ $menuItem->id }}" type="number" name="quantity" value="1" min="1" max="20"
                                                class="w-16 rounded-lg border-[#ddd9cf] px-2 py-2 text-center text-sm focus:border-[#d96a34] focus:ring-[#d96a34]">
                                            <button type="submit" class="rounded-lg bg-[#263b2c] px-3 py-2 text-xs font-bold text-white hover:bg-[#1d3022]">
                                                {{ __('Tambah') }}
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-lg bg-[#263b2c] px-3 py-2 text-xs font-bold text-white hover:bg-[#1d3022]">
                                        {{ __('Masuk untuk memesan') }}
                                    </a>
                                @endauth
                            @else
                                <p class="mt-4 text-xs font-semibold text-[#849085]">{{ __('Pemesanan tersedia saat restoran buka.') }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
