@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">Akun saya</p>
        <h1 class="mt-2 text-3xl font-black text-[#263b2c]">Profil Saya</h1>
        <p class="mt-3 text-[#788278]">Informasi akun yang kamu gunakan di Jajanin Aja.</p>

        <div class="mt-8 grid gap-5 rounded-3xl border border-[#eeeae1] bg-white p-6 shadow-sm sm:grid-cols-2 sm:p-8">
            <div class="grid gap-2">
                <span class="text-sm font-bold text-[#788278]">Nama</span>
                <span class="font-semibold text-[#26332b]">{{ $user->name }}</span>
            </div>
            <div class="grid gap-2">
                <span class="text-sm font-bold text-[#788278]">Email</span>
                <span class="font-semibold text-[#26332b]">{{ $user->email }}</span>
            </div>
        </div>
    </section>
@endsection
