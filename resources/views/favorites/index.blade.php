@extends('layouts.app')

@section('title', __('Menu favorit'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Koleksi kamu') }}</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Menu favorit') }}</h1>

        @if ($menuItems->isEmpty())
            <div class="mt-7 rounded-2xl border border-dashed border-[#d8ded5] bg-white p-10 text-center">
                <p class="font-bold text-[#263b2c]">{{ __('Belum ada menu favorit.') }}</p>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Simpan menu yang kamu suka dari halaman restoran.') }}</p>
                <a href="{{ route('restaurants.index') }}" class="mt-4 inline-flex font-bold text-[#d96a34]">{{ __('Cari restoran') }} →</a>
            </div>
        @else
            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($menuItems as $menuItem)
                    <article class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-[#849085]">{{ $menuItem->restaurant->name }}</p>
                                <h2 class="mt-1 text-lg font-black text-[#263b2c]">{{ $menuItem->name }}</h2>
                                <p class="mt-1 text-sm text-[#788278]">{{ $menuItem->category?->name ?? __('Menu lainnya') }}</p>
                            </div>
                            <span class="font-black text-[#d96a34]">Rp{{ number_format((float) $menuItem->price, 0, ',', '.') }}</span>
                        </div>
                        @unless ($menuItem->is_available && $menuItem->restaurant->is_active)
                            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800">{{ __('Menu sedang tidak tersedia.') }}</p>
                        @endunless
                        <div class="mt-5 flex items-center justify-between gap-3">
                            <a href="{{ route('restaurants.show', $menuItem->restaurant) }}" class="text-sm font-bold text-[#405143]">{{ __('Lihat resto') }}</a>
                            <form method="POST" action="{{ route('favorites.destroy', $menuItem) }}">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm font-bold text-[#c15b38]">{{ __('Hapus favorit') }}</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-7">{{ $menuItems->links() }}</div>
        @endif
    </section>
@endsection
