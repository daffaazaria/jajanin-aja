@extends('layouts.app')

@section('title', __('Masuk'))

@section('content')
    <section class="mx-auto grid max-w-6xl px-5 py-10 sm:px-8 sm:py-16 lg:grid-cols-2 lg:gap-12">
        <div class="hidden rounded-[2rem] bg-[#eaf2e7] p-10 lg:block">
            <span class="grid size-14 place-items-center rounded-2xl bg-white text-3xl">👋</span>
            <h1 class="mt-8 max-w-md text-4xl font-black leading-tight text-[#263b2c]">
                {{ __('Selamat datang kembali.') }}
            </h1>
            <p class="mt-5 max-w-md leading-7 text-[#657361]">
                {{ __('Masuk untuk mengelola pesanan atau melanjutkan pencarian makanan.') }}
            </p>
        </div>

        <div class="mx-auto w-full max-w-md self-center rounded-[2rem] border border-[#eeeae1] bg-white p-6 shadow-sm sm:p-9">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Akun Jajanin Aja') }}</p>
            <h2 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Masuk') }}</h2>

            <form method="POST" action="{{ route('login') }}" class="mt-7 grid gap-5">
                @csrf
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                    @error('email')
                        <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                    @enderror
                </label>

                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Kata sandi') }}
                    <input type="password" name="password" required
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                </label>

                <label class="flex items-center gap-2 text-sm text-[#657361]">
                    <input type="checkbox" name="remember" value="1" class="rounded border-[#cfcbbf] text-[#d96a34] focus:ring-[#d96a34]">
                    {{ __('Tetap masuk') }}
                </label>

                <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3.5 font-bold text-white hover:bg-[#1d3022]">
                    {{ __('Masuk') }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[#788278]">
                <a href="{{ route('password.request') }}" class="font-bold text-[#d96a34] hover:underline">{{ __('Lupa kata sandi?') }}</a>
                <span class="mx-2">·</span>
                {{ __('Belum punya akun?') }}
                <a href="{{ route('register') }}" class="font-bold text-[#d96a34] hover:underline">{{ __('Daftar') }}</a>
            </p>
        </div>
    </section>
@endsection
