@extends('layouts.app')

@section('title', __('Preferensi notifikasi'))

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Preferensi notifikasi') }}</h1>
        <form method="POST" action="{{ route('notifications.preferences.update') }}" class="mt-7 grid gap-4 rounded-2xl border border-[#eeeae1] bg-white p-6">
            @csrf @method('PATCH')
            @foreach ([
                'email_enabled' => __('Email aktif'),
                'browser_enabled' => __('Notifikasi browser aktif'),
                'chat_email' => __('Email untuk chat baru'),
                'status_email' => __('Email untuk status pesanan'),
                'payment_email' => __('Email untuk pembayaran/pembatalan'),
            ] as $key => $label)
                <label class="flex items-center gap-3 text-sm font-bold text-[#405143]">
                    <input type="checkbox" name="{{ $key }}" value="1" @checked($preference->{$key})>
                    {{ $label }}
                </label>
            @endforeach
            <button type="submit" class="justify-self-start rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Simpan preferensi') }}</button>
        </form>
    </section>
@endsection
