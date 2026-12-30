@extends('layouts.app')

@section('title', __('Dashboard Penjual'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Merchant portal') }}</p>
                <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Seller Center') }}</h1>
                <p class="mt-2 text-[#788278]">{{ __('Kelola restoran dan pesananmu dari satu tempat.') }}</p>
            </div>
            @if ($restaurants->contains('is_active', true))
                <div class="flex gap-3">
                    <a href="{{ route('seller.menu-items.index') }}" class="rounded-xl border border-[#ddd9cf] bg-white px-4 py-3 text-sm font-bold text-[#405143]">{{ __('Kelola menu') }}</a>
                    <a href="{{ route('seller.orders.index') }}" class="rounded-xl bg-[#263b2c] px-4 py-3 text-sm font-bold text-white">{{ __('Lihat pesanan') }}</a>
                </div>
            @endif
        </div>

        @forelse ($restaurants as $restaurant)
            <article class="mt-6 rounded-2xl border border-[#eeeae1] bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-[#263b2c]">{{ $restaurant->name }}</h2>
                        <p class="mt-2 text-sm text-[#788278]">{{ $restaurant->address }}</p>
                    </div>
                    <span class="rounded-full px-4 py-2 text-sm font-bold {{ $restaurant->is_active ? 'bg-[#e7f2e4] text-[#456640]' : 'bg-amber-50 text-amber-800' }}">
                        {{ $restaurant->is_active ? __('Disetujui') : __('Menunggu review admin') }}
                    </span>
                </div>
                @if ($restaurant->is_active)
                    @php($stats = $analytics[$restaurant->id])
                    <div class="mt-5 grid gap-3 border-t border-[#eeeae1] pt-5 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl bg-[#f7f8f5] p-4"><p class="text-xs font-bold text-[#849085]">{{ __('Omzet hari ini') }}</p><p class="mt-2 text-lg font-black text-[#263b2c]">Rp{{ number_format($stats['today_revenue'], 0, ',', '.') }}</p></div>
                        <div class="rounded-xl bg-[#f7f8f5] p-4"><p class="text-xs font-bold text-[#849085]">{{ __('Omzet bulan ini') }}</p><p class="mt-2 text-lg font-black text-[#263b2c]">Rp{{ number_format($stats['month_revenue'], 0, ',', '.') }}</p></div>
                        <div class="rounded-xl bg-[#f7f8f5] p-4"><p class="text-xs font-bold text-[#849085]">{{ __('Rating') }}</p><p class="mt-2 text-lg font-black text-[#263b2c]">{{ $stats['average_rating'] ? number_format($stats['average_rating'], 1, ',', '.') : '-' }}</p></div>
                        <div class="rounded-xl bg-[#f7f8f5] p-4"><p class="text-xs font-bold text-[#849085]">{{ __('Dibatalkan') }}</p><p class="mt-2 text-lg font-black text-[#263b2c]">{{ $stats['cancelled'] }}</p></div>
                    </div>
                    <p class="mt-3 text-sm text-[#788278]">
                        {{ __('Menu terlaris') }}: <span class="font-bold text-[#405143]">{{ $stats['best_seller'] ?? '-' }}{{ $stats['best_seller_sold'] ? ' · '.$stats['best_seller_sold'].' sold' : '' }}</span>
                        @if ($stats['processing_minutes']) · {{ __('Rata-rata proses') }} {{ $stats['processing_minutes'] }} {{ __('menit') }} @endif
                    </p>
                    <div class="mt-5 grid gap-3 border-t border-[#eeeae1] pt-5 sm:grid-cols-3">
                        <p class="text-sm text-[#657361]">{{ __(':count menu tersedia', ['count' => $restaurant->available_menu_items_count]) }}</p>
                        <form method="POST" action="{{ route('seller.restaurants.availability', $restaurant) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_open" value="{{ $restaurant->is_open ? '0' : '1' }}">
                            <button type="submit" class="text-sm font-bold text-[#405143]">
                                {{ __('Status: :status', ['status' => $restaurant->is_open ? __('Buka · Tutup restoran') : __('Tutup · Buka restoran')]) }}
                            </button>
                        </form>
                        <a href="{{ route('restaurants.show', $restaurant) }}" class="text-sm font-bold text-[#d96a34]">{{ __('Lihat halaman resto') }} →</a>
                        <a href="{{ route('seller.restaurants.hours', $restaurant) }}" class="text-sm font-bold text-[#405143]">{{ __('Jam operasional') }}</a>
                        <a href="{{ route('seller.restaurants.pickup-slots', $restaurant) }}" class="text-sm font-bold text-[#405143]">{{ __('Slot pickup') }}</a>
                        <form method="POST" action="{{ route('seller.restaurants.image', $restaurant) }}" enctype="multipart/form-data" class="flex gap-2">
                            @csrf
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="text-xs">
                            <button type="submit" class="text-sm font-bold text-[#d96a34]">{{ __('Upload foto resto') }}</button>
                        </form>
                    </div>
                @else
                    <p class="mt-5 border-t border-[#eeeae1] pt-5 text-sm leading-6 text-[#657361]">
                        {{ __('Restoranmu belum tampil ke pembeli. Setelah disetujui, kamu bisa mengelola menu dan pesanan dari Seller Center.') }}
                    </p>
                @endif
            </article>
        @empty
            <div class="mt-6 rounded-2xl border border-dashed border-[#d8ded5] bg-white p-8 text-center">
                <p class="font-bold text-[#263b2c]">{{ __('Belum ada restoran pada akun ini.') }}</p>
                <a href="{{ route('register.restaurant') }}" class="mt-3 inline-flex font-bold text-[#d96a34]">{{ __('Daftarkan restoran') }}</a>
            </div>
        @endforelse
    </section>
@endsection
