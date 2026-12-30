@extends('layouts.app')
@section('title', __('Kebijakan privasi'))
@section('content')
<section class="mx-auto max-w-3xl px-5 py-12 sm:px-8"><h1 class="text-3xl font-black text-[#263b2c]">{{ __('Kebijakan privasi') }}</h1><div class="mt-6 grid gap-4 leading-7 text-[#788278]"><p>{{ __('Jajanin Aja menyimpan nama, email, pesanan, chat, favorit, dan ulasan untuk menjalankan layanan.') }}</p><p>{{ __('Data tidak dijual. Data pembayaran diproses oleh Midtrans sesuai kebijakan mereka.') }}</p><p>{{ __('Pengguna dapat mengekspor atau menghapus akun melalui Profil.') }}</p></div></section>
@endsection
