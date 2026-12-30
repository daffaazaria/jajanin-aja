@extends('layouts.app')
@section('title', __('Syarat layanan'))
@section('content')
<section class="mx-auto max-w-3xl px-5 py-12 sm:px-8"><h1 class="text-3xl font-black text-[#263b2c]">{{ __('Syarat layanan') }}</h1><div class="mt-6 grid gap-4 leading-7 text-[#788278]"><p>{{ __('Dengan menggunakan Jajanin Aja, pengguna setuju menggunakan layanan untuk pemesanan makanan dan pickup langsung.') }}</p><p>{{ __('Pembeli bertanggung jawab atas pembayaran dan pengambilan pesanan. Restoran bertanggung jawab atas ketersediaan, kualitas, dan informasi menu.') }}</p><p>{{ __('Pembatalan/refund mengikuti kebijakan yang ditampilkan pada pesanan.') }}</p></div></section>
@endsection
