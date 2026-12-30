@extends('layouts.app')

@section('title', __('Restoran favorit'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Koleksi kamu') }}</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Restoran favorit') }}</h1>

        @if ($restaurants->isEmpty())
            <div class="mt-7 rounded-2xl border border-dashed border-[#d8ded5] bg-white p-10 text-center">
                <p class="font-bold text-[#263b2c]">{{ __('Belum ada restoran favorit.') }}</p>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Simpan restoran yang sering kamu kunjungi dari halaman restorannya.') }}</p>
                <a href="{{ route('restaurants.index') }}" class="mt-4 inline-flex font-bold text-[#d96a34]">{{ __('Cari restoran') }} →</a>
            </div>
        @else
            <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($restaurants as $restaurant)
                    <article class="overflow-hidden rounded-3xl border border-[#eeeae1] bg-white">
                        <a href="{{ route('restaurants.show', $restaurant) }}" class="block p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="text-lg font-extrabold text-[#263b2c]">{{ $restaurant->name }}</h2>
                                <span class="shrink-0 rounded-lg bg-[#f7f3e9] px-2.5 py-1 text-xs font-bold text-[#657261]">
                                    {{ __(':count menu', ['count' => $restaurant->available_menu_items_count]) }}
                                </span>
                            </div>
                            <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-[#788278]">
                                {{ $restaurant->description ?: __('Temukan menu andalan dan pilihan favorit dari restoran ini.') }}
                            </p>
                            <p class="mt-4 text-sm text-[#68756a]">{{ $restaurant->address }}</p>
                            <span class="mt-5 inline-flex text-sm font-bold text-[#d96a34]">{{ __('Lihat restoran') }} →</span>
                        </a>
                        <form method="POST" action="{{ route('restaurant-favorites.destroy', $restaurant) }}" class="border-t border-[#eeeae1] px-5 py-4 text-right">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-bold text-[#c15b38]">{{ __('Hapus favorit') }}</button>
                        </form>
                    </article>
                @endforeach
            </div>
            <div class="mt-7">{{ $restaurants->links() }}</div>
        @endif
    </section>
@endsection
