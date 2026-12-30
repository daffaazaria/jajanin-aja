@extends('layouts.app')

@section('title', __('Reset kata sandi'))

@section('content')
    <section class="mx-auto max-w-md px-5 py-16">
        <div class="rounded-[2rem] border border-[#eeeae1] bg-white p-7 sm:p-9">
            <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Buat kata sandi baru') }}</h1>
            <form method="POST" action="{{ route('password.update') }}" class="mt-6 grid gap-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    Email
                    <input type="email" name="email" value="{{ old('email', $email) }}" required autofocus class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                    @error('email')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Kata sandi baru') }}
                    <input type="password" name="password" required class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                    @error('password')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    {{ __('Ulangi kata sandi baru') }}
                    <input type="password" name="password_confirmation" required class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                </label>
                <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 font-bold text-white">{{ __('Reset kata sandi') }}</button>
            </form>
        </div>
    </section>
@endsection
