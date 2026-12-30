@extends('layouts.app')

@section('title', __('Temukan restoran'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 pt-10 sm:px-8 sm:pt-16">
        <div class="overflow-hidden rounded-[2rem] bg-[#eaf2e7] px-6 py-10 sm:px-12 sm:py-14">
            <div class="max-w-2xl">
                <p class="mb-4 inline-flex rounded-full bg-white/80 px-4 py-2 text-sm font-bold text-[#55724f]">
                    {{ __('Pilihan enak dari UMKM lokal') }}
                </p>
                <h1 class="text-4xl font-black leading-tight tracking-tight text-[#263b2c] sm:text-6xl">
                    {{ __('Lagi pengen makan apa?') }}
                </h1>
                <p class="mt-4 max-w-xl text-base leading-7 text-[#5e6f60] sm:text-lg">
                    {{ __('Temukan menu favoritmu, pesan secara online, lalu ambil langsung di restorannya.') }}
                </p>
            </div>

            <form action="{{ route('restaurants.index') }}" method="GET" class="mt-8 grid gap-3 rounded-2xl bg-white p-3 shadow-sm sm:grid-cols-[minmax(0,1fr)_220px_auto]">
                <input type="hidden" name="lat" value="{{ $filters['lat'] ?? '' }}" data-location-lat>
                <input type="hidden" name="lng" value="{{ $filters['lng'] ?? '' }}" data-location-lng>
                <label class="flex items-center gap-3 px-3">
                    <span aria-hidden="true" class="text-xl">⌕</span>
                    <span class="sr-only">{{ __('Cari restoran atau menu') }}</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="{{ __('Cari restoran atau menu...') }}"
                        class="w-full border-0 bg-transparent py-3 text-sm text-[#26332b] outline-none placeholder:text-[#9aa198] focus:ring-0"
                    >
                </label>
                <label class="flex items-center border-t border-[#eeece6] px-3 sm:border-l sm:border-t-0">
                    <span class="sr-only">{{ __('Pilih kategori') }}</span>
                    <select name="category" class="w-full border-0 bg-transparent py-3 text-sm font-medium text-[#59675b] outline-none focus:ring-0">
                        <option value="">{{ __('Semua kategori') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="rounded-xl bg-[#e77a42] px-7 py-3 text-sm font-bold text-white transition hover:bg-[#d96a34]">
                    {{ __('Cari makanan') }}
                </button>
                <input type="number" name="min_price" value="{{ $filters['min_price'] ?? '' }}" min="0" placeholder="{{ __('Harga minimum') }}" class="rounded-xl border border-[#eeece6] px-3 py-3 text-sm">
                <input type="number" name="max_price" value="{{ $filters['max_price'] ?? '' }}" min="0" placeholder="{{ __('Harga maksimum') }}" class="rounded-xl border border-[#eeece6] px-3 py-3 text-sm">
                <select name="sort" class="rounded-xl border border-[#eeece6] px-3 py-3 text-sm">
                    <option value="">{{ __('Urutkan') }}</option>
                    <option value="rating" @selected(($filters['sort'] ?? '') === 'rating')>{{ __('Rating tertinggi') }}</option>
                    <option value="price_low" @selected(($filters['sort'] ?? '') === 'price_low')>{{ __('Harga terendah') }}</option>
                    <option value="open" @selected(($filters['sort'] ?? '') === 'open')>{{ __('Buka dulu') }}</option>
                </select>
                <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="open_only" value="1" @checked(($filters['open_only'] ?? false))> {{ __('Hanya yang buka') }}</label>
                <button type="button" data-near-me class="rounded-xl border border-[#dfe7db] px-5 py-3 text-sm font-bold text-[#405143]">
                    {{ __('Dekat saya') }}
                </button>
            </form>
        </div>
    </section>

    @if ($searchHistory)
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            <p class="text-xs font-bold text-[#849085]">{{ __('Pencarian terakhir') }}: {{ implode(' · ', $searchHistory) }}</p>
        </section>
    @endif
    @if ($recommendedRestaurants->isNotEmpty() && empty(array_filter($filters)))
        <section class="mx-auto max-w-7xl px-5 py-8 sm:px-8">
            <h2 class="text-xl font-black text-[#263b2c]">{{ __('Rekomendasi populer') }}</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach ($recommendedRestaurants as $restaurant)
                    <a href="{{ route('restaurants.show', $restaurant) }}" class="rounded-xl border bg-white px-4 py-3 text-sm font-bold text-[#405143]">{{ $restaurant->name }}</a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Pilihan untukmu') }}</p>
                <h2 class="mt-2 text-2xl font-black tracking-tight text-[#263b2c] sm:text-3xl">
                    {{ __('Restoran pilihan') }}
                </h2>
            </div>
            <p class="text-sm text-[#788278]">
                {{ __(':count restoran ditemukan', ['count' => $restaurants->total()]) }}
            </p>
        </div>

        @if ($restaurants->isEmpty())
            <div class="rounded-3xl border border-dashed border-[#d8ded5] bg-white px-6 py-14 text-center">
                <span class="text-4xl" aria-hidden="true">🔎</span>
                <h3 class="mt-4 text-lg font-bold text-[#263b2c]">{{ __('Belum ada yang cocok') }}</h3>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Coba kata kunci atau kategori yang berbeda.') }}</p>
                <a href="{{ route('restaurants.index') }}" class="mt-5 inline-flex font-bold text-[#d96a34] hover:underline">
                    {{ __('Lihat semua restoran') }}
                </a>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($restaurants as $restaurant)
                    <article class="group overflow-hidden rounded-3xl border border-[#eeeae1] bg-white transition hover:-translate-y-1 hover:shadow-xl hover:shadow-[#334b35]/10">
                        <a href="{{ route('restaurants.show', $restaurant) }}" class="block">
                            <div class="relative grid h-48 place-items-center overflow-hidden bg-[#f3eadb]">
                                <span class="absolute -right-5 -top-12 size-48 rounded-full bg-white/35"></span>
                                @if ($restaurant->image_path)
                                    <img src="{{ Storage::url($restaurant->image_path) }}" alt="{{ $restaurant->name }}" class="absolute inset-0 size-full object-cover">
                                @else
                                    <span class="relative text-7xl transition group-hover:scale-110" aria-hidden="true">🥘</span>
                                @endif
                                <span class="absolute left-4 top-4 rounded-full px-3 py-1.5 text-xs font-bold {{ $restaurant->is_open ? 'bg-[#e7f2e4] text-[#4c7248]' : 'bg-white/90 text-[#7b8179]' }}">
                                    {{ $restaurant->is_open ? __('Buka') : __('Tutup') }}
                                </span>
                                <span class="absolute bottom-4 right-4 rounded-full bg-white/90 px-3 py-1.5 text-xs font-semibold text-[#59675b]">
                                    {{ __('Ambil di tempat') }}
                                </span>
                            </div>
                            <div class="p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-lg font-extrabold text-[#263b2c] group-hover:text-[#d96a34]">
                                        {{ $restaurant->name }}
                                    </h3>
                                    <span class="shrink-0 rounded-lg bg-[#f7f3e9] px-2.5 py-1 text-xs font-bold text-[#657261]">
                                        {{ __(':count menu', ['count' => $restaurant->available_menu_items_count]) }}
                                    </span>
                                </div>
                                <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-[#788278]">
                                    {{ $restaurant->description ?: __('Temukan menu andalan dan pilihan favorit dari restoran ini.') }}
                                </p>
                                <p class="mt-3 text-sm font-bold text-[#657261]">
                                    @if ($restaurant->reviews_count > 0)
                                        ⭐ {{ number_format((float) $restaurant->average_rating, 1, ',', '.') }}
                                        <span class="font-normal text-[#788278]">({{ $restaurant->reviews_count }} {{ __('ulasan') }})</span>
                                    @else
                                        <span class="font-normal text-[#788278]">{{ __('Belum ada ulasan') }}</span>
                                    @endif
                                </p>
                                <p class="mt-4 flex items-center gap-2 text-sm text-[#68756a]">
                                    <span aria-hidden="true">📍</span>
                                    <span class="line-clamp-1">{{ $restaurant->address }}</span>
                                </p>
                                @if (isset($restaurant->distance_km))
                                    <p class="mt-2 text-xs font-bold text-[#d96a34]">
                                        {{ number_format((float) $restaurant->distance_km, 1, ',', '.') }} km {{ __('dari lokasi kamu') }}
                                    </p>
                                @endif
                                <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#d96a34]">
                                    {{ __('Lihat restoran') }} <span aria-hidden="true">→</span>
                                </span>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $restaurants->links() }}
            </div>
        @endif
    </section>
@endsection
