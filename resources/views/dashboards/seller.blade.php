@extends('layouts.app')

@section('title', 'Dashboard Penjual')

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">Area penjual</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">Dashboard Penjual</h1>
        @forelse (auth()->user()->restaurants as $restaurant)
            <div class="mt-6 rounded-2xl border border-[#eeeae1] bg-white p-6">
                <h2 class="text-xl font-black">{{ $restaurant->name }}</h2>
                <p class="mt-2 text-sm text-[#788278]">{{ $restaurant->address }}</p>
                <p class="mt-4 text-sm">
                    Status: <strong>{{ $restaurant->is_active ? 'Aktif' : 'Menunggu aktivasi admin' }}</strong>
                </p>
            </div>
        @empty
            <p class="mt-3 text-[#788278]">Belum ada restoran yang terdaftar.</p>
        @endforelse
    </section>
@endsection
