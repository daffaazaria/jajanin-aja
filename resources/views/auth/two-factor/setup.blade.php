@extends('layouts.app')

@section('title', __('Pengaturan 2FA'))

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="rounded-[2rem] border border-[#eeeae1] bg-white p-7 sm:p-9">
            <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Autentikasi dua langkah') }}</h1>
            <p class="mt-3 text-sm leading-6 text-[#788278]">{{ __('Aktifkan 2FA untuk melindungi akun seller/admin. Gunakan aplikasi authenticator seperti Google Authenticator atau Authy.') }}</p>

            @if ($enabled)
                <div class="mt-6 rounded-xl bg-[#e7f2e4] px-4 py-3 text-sm font-bold text-[#456640]">{{ __('2FA sudah aktif.') }}</div>
                <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-6 grid gap-4">
                    @csrf
                    @method('DELETE')
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Kata sandi saat ini') }}
                        <input type="password" name="password" required class="rounded-xl border-[#ddd9cf] px-4 py-3">
                    </label>
                    <button type="submit" class="justify-self-start rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white">{{ __('Nonaktifkan 2FA') }}</button>
                </form>
            @else
                <div class="mt-6">
                    <p class="text-sm font-bold text-[#405143]">{{ __('Masukkan setup key secara manual') }}</p>
                    <code class="mt-2 block break-all rounded-xl bg-[#f7f3e9] px-4 py-3 text-sm font-bold text-[#263b2c]">{{ $secret }}</code>
                </div>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-6 grid gap-4">
                    @csrf
                    <label class="grid gap-2 text-sm font-bold text-[#405143]">
                        {{ __('Kode 6 digit dari authenticator') }}
                        <input type="text" name="one_time_password" inputmode="numeric" autocomplete="one-time-code" required maxlength="6" class="rounded-xl border-[#ddd9cf] px-4 py-3">
                    </label>
                    @error('one_time_password')<p class="text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                    <button type="submit" class="justify-self-start rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Aktifkan 2FA') }}</button>
                </form>
            @endif

            @if ($recoveryCodes)
                <div class="mt-7 rounded-2xl bg-amber-50 p-5">
                    <p class="font-black text-amber-900">{{ __('Simpan recovery codes ini sekarang') }}</p>
                    <p class="mt-2 text-sm text-amber-800">{{ __('Codes tidak akan ditampilkan lagi. Simpan di tempat aman.') }}</p>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($recoveryCodes as $code)
                            <code class="rounded-lg bg-white px-3 py-2 text-sm font-bold">{{ $code }}</code>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
