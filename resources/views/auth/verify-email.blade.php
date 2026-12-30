@extends('layouts.app')

@section('title', __('Verifikasi email'))

@section('content')
    <section class="mx-auto max-w-xl px-5 py-16">
        <div class="rounded-[2rem] border border-[#eeeae1] bg-white p-7 text-center sm:p-10">
            <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Verifikasi emailmu') }}</h1>
            <p class="mt-4 leading-7 text-[#788278]">{{ __('Kami telah mengirim tautan verifikasi ke emailmu. Buka email tersebut untuk mengaktifkan akun sepenuhnya.') }}</p>
            <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
                @csrf
                <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Kirim ulang tautan verifikasi') }}</button>
            </form>
        </div>
    </section>
@endsection
