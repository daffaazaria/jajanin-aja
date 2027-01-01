@extends('layouts.app')

@section('title', __('Kamu sedang offline'))

@section('content')
    <section class="mx-auto flex max-w-lg flex-col items-center px-5 py-24 text-center sm:px-8">
        <span class="text-6xl" aria-hidden="true">📡</span>
        <h1 class="mt-6 text-2xl font-black text-[#263b2c]">{{ __('Kamu sedang offline') }}</h1>
        <p class="mt-3 text-[#788278]">
            {{ __('Halaman ini tidak tersedia saat kamu tidak terhubung ke internet. Periksa koneksi dan coba lagi.') }}
        </p>
        <button type="button" onclick="window.location.reload()"
            class="mt-8 rounded-xl bg-[#263b2c] px-6 py-3 font-bold text-white">
            {{ __('Coba lagi') }}
        </button>
        <a href="/" class="mt-4 text-sm font-bold text-[#849085] hover:text-[#263b2c]">
            {{ __('Kembali ke beranda') }}
        </a>
    </section>
@endsection
