@extends('layouts.app')

@section('title', __('Profil Saya'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Profil') }}</h1>
        <div class="mt-7 grid gap-4 rounded-2xl border border-[#eeeae1] bg-white p-6">
            <p><span class="font-bold">{{ __('Nama') }}:</span> {{ $user->name }}</p>
            <p><span class="font-bold">Email:</span> {{ $user->email }}</p>
            <a href="{{ route('account.export') }}" class="inline-flex font-bold text-[#d96a34]">{{ __('Ekspor data akun') }}</a>
            <form method="POST" action="{{ route('account.destroy') }}" class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4">
                @csrf @method('DELETE')
                <label class="grid gap-2 text-sm font-bold text-red-900">{{ __('Kata sandi saat ini') }}<input type="password" name="password" required class="rounded-xl border-red-200 px-4 py-3"></label>
                <button type="submit" class="mt-3 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white">{{ __('Hapus akun') }}</button>
            </form>
        </div>
    </section>
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Akun saya') }}</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Profil Saya') }}</h1>
        <p class="mt-3 text-[#788278]">{{ __('Informasi akun yang kamu gunakan di Jajanin Aja.') }}</p>

        <div class="mt-8 grid gap-5 rounded-3xl border border-[#eeeae1] bg-white p-6 shadow-sm sm:grid-cols-2 sm:p-8">
            <div class="grid gap-2">
                <span class="text-sm font-bold text-[#788278]">{{ __('Nama') }}</span>
                <span class="font-semibold text-[#26332b]">{{ $user->name }}</span>
            </div>
            <div class="grid gap-2">
                <span class="text-sm font-bold text-[#788278]">{{ __('Email') }}</span>
                <span class="font-semibold text-[#26332b]">{{ $user->email }}</span>
            </div>
        </div>
    </section>
@endsection
