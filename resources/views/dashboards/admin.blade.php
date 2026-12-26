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
    </section>
@endsection
