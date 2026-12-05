@extends('layouts.app')

@section('title', 'Kelola menu')

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('seller.dashboard') }}" class="text-sm font-bold text-[#d96a34]">← Kembali ke Seller Center</a>
        <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">Seller Center</p>
                <h1 class="mt-2 text-3xl font-black text-[#263b2c]">Menu restoran</h1>
            </div>
            <a href="{{ route('seller.menu-items.create') }}" class="rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">Tambah menu</a>
        </div>

        <div class="mt-7 grid gap-4">
            @forelse ($menuItems as $menuItem)
                <article class="flex flex-wrap items-center justify-between gap-5 rounded-2xl border border-[#eeeae1] bg-white p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-[#849085]">{{ $menuItem->restaurant->name }} · {{ $menuItem->category?->name ?? 'Menu lainnya' }}</p>
                        <h2 class="mt-1 text-lg font-black text-[#263b2c]">{{ $menuItem->name }}</h2>
                        <p class="mt-1 text-sm text-[#788278]">Rp{{ number_format((float) $menuItem->price, 0, ',', '.') }} · {{ $menuItem->is_available ? 'Tersedia' : 'Habis' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('seller.menu-items.edit', $menuItem) }}" class="rounded-lg border border-[#ddd9cf] px-4 py-2 text-sm font-bold text-[#405143]">Edit</a>
                        <form method="POST" action="{{ route('seller.menu-items.destroy', $menuItem) }}" onsubmit="return confirm('Hapus menu ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-bold text-red-700">Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#d8ded5] bg-white p-10 text-center text-[#788278]">
                    Belum ada menu aktif. Tambahkan menu pertamamu.
                </div>
            @endforelse
        </div>
    </section>
@endsection
