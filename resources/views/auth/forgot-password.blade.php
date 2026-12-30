@extends('layouts.app')

@section('title', __('Lupa kata sandi'))

@section('content')
    <section class="mx-auto max-w-md px-5 py-16">
        <div class="rounded-[2rem] border border-[#eeeae1] bg-white p-7 sm:p-9">
            <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Lupa kata sandi') }}</h1>
            <p class="mt-3 text-sm leading-6 text-[#788278]">{{ __('Masukkan emailmu. Kami akan mengirim tautan untuk membuat kata sandi baru.') }}</p>
            <form method="POST" action="{{ route('password.email') }}" class="mt-6 grid gap-5">
                @csrf
                <label class="grid gap-2 text-sm font-bold text-[#405143]">
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                    @error('email')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 font-bold text-white">{{ __('Kirim tautan reset') }}</button>
            </form>
        </div>
    </section>
@endsection
