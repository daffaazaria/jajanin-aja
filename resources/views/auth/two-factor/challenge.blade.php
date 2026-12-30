@extends('layouts.app')

@section('title', __('Verifikasi 2FA'))

@section('content')
    <section class="mx-auto max-w-md px-5 py-16">
        <div class="rounded-[2rem] border border-[#eeeae1] bg-white p-7 sm:p-9">
            <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Verifikasi dua langkah') }}</h1>
            <p class="mt-3 text-sm leading-6 text-[#788278]">{{ __('Masukkan kode 6 digit dari aplikasi authenticator.') }}</p>
            <form method="POST" action="{{ route('two-factor.authenticate') }}" class="mt-6 grid gap-5">
                @csrf
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Kode authenticator') }}
                    <input type="text" name="one_time_password" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="rounded-xl border-[#ddd9cf] px-4 py-3">
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Atau recovery code') }}
                    <input type="text" name="recovery_code" maxlength="20" class="rounded-xl border-[#ddd9cf] px-4 py-3">
                </label>
                @error('one_time_password')<p class="text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 font-bold text-white">{{ __('Verifikasi') }}</button>
            </form>
        </div>
    </section>
@endsection
