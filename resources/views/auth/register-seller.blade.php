@extends('layouts.app')

@section('title', __('Daftar Restoran'))

@section('content')
    <section class="bg-[#263b2c] text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-5 py-12 sm:px-8 lg:grid-cols-[1fr_420px] lg:items-center lg:py-16">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-[#f6b68e]">{{ __('Jajanin Aja for Merchant') }}</p>
                <h1 class="mt-3 max-w-xl text-4xl font-black leading-tight sm:text-5xl">{{ __('Tambah restoranmu dan jangkau pembeli sekitar kampus.') }}</h1>
                <p class="mt-5 max-w-xl leading-7 text-[#dce5dc]">{{ __('Daftar gratis, kelola menu, dan terima pesanan dari satu dashboard.') }}</p>
            </div>
            <div class="rounded-[2rem] bg-[#eaf2e7] p-5 text-5xl text-center lg:p-8">🍜</div>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="rounded-[2rem] border border-[#eeeae1] bg-white p-6 shadow-sm sm:p-9">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Pendaftaran mitra') }}</p>
            <h2 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Informasi pemilik dan restoran') }}</h2>
            <p class="mt-2 text-sm text-[#788278]">{{ __('Data restoran akan ditinjau sebelum dapat menerima pesanan.') }}</p>

            <form method="POST" action="{{ route('register.restaurant') }}" class="mt-8 grid gap-6">
                @csrf
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Nama pemilik') }}
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" required autofocus
                            class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                        @error('owner_name')
                            <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Nomor WhatsApp') }}
                        <input type="tel" name="phone" value="{{ old('phone') }}" required
                            class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                        @error('phone')
                            <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                </div>

                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" required
                        class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                    @error('email')
                        <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                    @enderror
                </label>

                <div class="grid gap-5 sm:grid-cols-2">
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
                </div>

                <div class="border-t border-[#eeeae1] pt-6 grid gap-5">
                    <h3 class="text-lg font-black text-[#263b2c]">{{ __('Profil restoran') }}</h3>
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Nama restoran') }}
                        <input type="text" name="restaurant_name" value="{{ old('restaurant_name') }}" required
                            class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">
                        @error('restaurant_name')
                            <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Alamat restoran') }}
                        <textarea name="restaurant_address" rows="2" required
                            class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">{{ old('restaurant_address') }}</textarea>
                        @error('restaurant_address')
                            <span class="text-xs font-normal text-red-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Deskripsi restoran') }}
                        <textarea name="restaurant_description" rows="3"
                            class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">{{ old('restaurant_description') }}</textarea>
                    </label>
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Instruksi pickup') }}
                        <textarea name="pickup_instructions" rows="2"
                            placeholder="{{ __('Contoh: Ambil pesanan di kasir depan.') }}"
                            class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal text-[#26332b] focus:border-[#d96a34] focus:ring-[#d96a34]">{{ old('pickup_instructions') }}</textarea>
                    </label>
                </div>

                <button type="submit" class="rounded-xl bg-[#e77a42] px-5 py-3.5 font-bold text-white hover:bg-[#d96a34]">
                    {{ __('Kirim pendaftaran restoran') }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[#788278]">
                {{ __('Sudah punya akun?') }}
                <a href="{{ route('login') }}" class="font-bold text-[#d96a34] hover:underline">{{ __('Masuk') }}</a>
            </p>
        </div>
    </section>
@endsection
