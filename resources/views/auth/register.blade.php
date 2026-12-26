@extends('layouts.app')

@section('title', __('Daftar'))

@section('content')
    <section class="mx-auto grid max-w-6xl px-5 py-10 sm:px-8 sm:py-16 lg:grid-cols-2 lg:gap-12">
        <div class="hidden rounded-[2rem] bg-[#eaf2e7] p-10 lg:block">
            <span class="grid size-14 place-items-center rounded-2xl bg-white text-3xl">🍜</span>
            <h1 class="mt-8 max-w-md text-4xl font-black leading-tight text-[#263b2c]">
                {{ __('Mulai jajan dari UMKM sekitar kampus.') }}
            </h1>
            <p class="mt-5 max-w-md leading-7 text-[#657361]">
                {{ __('Pesan makanan favoritmu dan ambil langsung di restoran pilihan.') }}
            </p>
            <a href="{{ route('register.restaurant') }}" class="mt-8 inline-flex rounded-xl border border-[#dfe7db] bg-white px-5 py-3 text-sm font-bold text-[#405143] hover:border-[#d96a34]">
                {{ __('Daftarkan restoranmu') }}
            </a>
        </div>

        <div class="mx-auto w-full max-w-md self-center rounded-[2rem] border border-[#eeeae1] bg-white p-6 shadow-sm sm:p-9">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Pembeli baru') }}</p>
            <h2 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Buat akun') }}</h2>

            <form method="POST" action="{{ route('register') }}" class="mt-7 grid gap-5">
                @csrf
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Nama lengkap') }}
                    <input type="text" name="name" value="{{ old('name') }}" required autofocus
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                    @error('name')
                        <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                    @enderror
                </label>

                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" required
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                    @error('email')
                        <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                    @enderror
                </label>

                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Kata sandi') }}
                    <input type="password" name="password" required
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                    @error('password')
                        <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                    @enderror
                </label>

                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Ulangi kata sandi') }}
                    <input type="password" name="password_confirmation" required
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                </label>

                <button type="submit" class="mt-1 rounded-xl bg-[#e77a42] px-5 py-3.5 font-bold text-white hover:bg-[#d96a34]">
                    {{ __('Buat akun') }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[#788278]">
                {{ __('Sudah punya akun?') }}
                <a href="{{ route('login') }}" class="font-bold text-[#d96a34] hover:underline">{{ __('Masuk') }}</a>
            </p>
        </div>
    </section>
@endsection
