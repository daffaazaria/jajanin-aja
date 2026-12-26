@extends('layouts.app')

@section('title', __('Review restoran'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Persetujuan mitra') }}</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Review pendaftaran restoran') }}</h1>
        <p class="mt-2 text-[#788278]">{{ __('Restoran yang disetujui akan tampil ke pembeli dan dapat mengelola menu.') }}</p>

        <div class="mt-7 grid gap-4">
            @forelse ($restaurants as $restaurant)
                <article class="rounded-2xl border border-[#eeeae1] bg-white p-6">
                    <div class="flex flex-wrap items-start justify-between gap-5">
                        <div>
                            <h2 class="text-xl font-black text-[#263b2c]">{{ $restaurant->name }}</h2>
                            <p class="mt-2 text-sm text-[#657361]">{{ $restaurant->description ?: __('Tidak ada deskripsi.') }}</p>
                            <dl class="mt-4 grid gap-2 text-sm text-[#788278]">
                                <div><dt class="inline font-bold text-[#405143]">{{ __('Pemilik:') }}</dt> <dd class="inline">{{ $restaurant->owner?->name }} · {{ $restaurant->owner?->email }}</dd></div>
                                <div><dt class="inline font-bold text-[#405143]">{{ __('Telepon:') }}</dt> <dd class="inline">{{ $restaurant->phone ?: __('Belum diisi') }}</dd></div>
                                <div><dt class="inline font-bold text-[#405143]">{{ __('Alamat:') }}</dt> <dd class="inline">{{ $restaurant->address }}</dd></div>
                                <div><dt class="inline font-bold text-[#405143]">{{ __('Pickup:') }}</dt> <dd class="inline">{{ $restaurant->pickup_instructions ?: __('Tidak ada instruksi tambahan.') }}</dd></div>
                            </dl>
                        </div>
                        <form method="POST" action="{{ route('admin.restaurants.update', $restaurant) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white hover:bg-[#1d3022]">
                                {{ __('Setujui restoran') }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#d8ded5] bg-white p-10 text-center text-[#788278]">
                    {{ __('Tidak ada pendaftaran restoran yang menunggu review.') }}
                </div>
            @endforelse
        </div>

        <div class="mt-7">{{ $restaurants->links() }}</div>
    </section>
@endsection
