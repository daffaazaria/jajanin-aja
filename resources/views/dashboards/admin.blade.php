@extends('layouts.app')

@section('title', __('Dashboard Admin'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Area admin') }}</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Dashboard Admin') }}</h1>
        <p class="mt-3 text-[#788278]">{{ __('Tinjau pendaftaran mitra sebelum restoran mulai tampil ke pembeli.') }}</p>
        <a href="{{ route('admin.restaurants.index') }}" class="mt-6 inline-flex rounded-xl bg-[#263b2c] px-5 py-3 font-bold text-white">
            {{ __('Review pendaftaran restoran') }}
        </a>
        <div class="mt-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5"><p class="text-xs font-bold text-[#849085]">{{ __('Pengguna') }}</p><p class="mt-2 text-2xl font-black">{{ $kpi['users'] }}</p></div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5"><p class="text-xs font-bold text-[#849085]">{{ __('Restoran aktif') }}</p><p class="mt-2 text-2xl font-black">{{ $kpi['active_restaurants'] }}</p></div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5"><p class="text-xs font-bold text-[#849085]">{{ __('Pesanan dibayar') }}</p><p class="mt-2 text-2xl font-black">{{ $kpi['paid_orders'] }}</p></div>
            <div class="rounded-2xl border border-[#eeeae1] bg-white p-5"><p class="text-xs font-bold text-[#849085]">{{ __('Pendapatan') }}</p><p class="mt-2 text-2xl font-black">Rp{{ number_format($kpi['revenue'], 0, ',', '.') }}</p></div>
        </div>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.users.index') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('User management') }}</a>
            <a href="{{ route('admin.restaurants.management') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Kelola restoran') }}</a>
            <a href="{{ route('admin.categories.index') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Kategori') }}</a>
            <a href="{{ route('admin.reviews.index') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Moderasi ulasan') }}</a>
            <a href="{{ route('admin.refunds.index') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Refund') }}</a>
            <a href="{{ route('admin.reports.transactions') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Laporan transaksi') }}</a>
            <a href="{{ route('admin.support.index') }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Tiket dukungan') }}</a>
        </div>
    </section>
@endsection
