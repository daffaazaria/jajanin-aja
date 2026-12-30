@extends('layouts.app')

@section('title', __('Slot pickup'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Slot pickup') }} · {{ $restaurant->name }}</h1>
        <form method="POST" action="{{ route('seller.restaurants.pickup-slots.store', $restaurant) }}" class="mt-7 grid gap-4 rounded-2xl border border-[#eeeae1] bg-white p-6 sm:grid-cols-2">
            @csrf
            <label class="grid gap-2 text-sm font-bold">{{ __('Tanggal') }}<input type="date" name="date" required min="{{ today()->format('Y-m-d') }}" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Kapasitas') }}<input type="number" name="capacity" required min="1" max="1000" value="10" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Mulai') }}<input type="time" name="start_time" required class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Selesai') }}<input type="time" name="end_time" required class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <button type="submit" class="self-end rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Tambah slot') }}</button>
        </form>
        <div class="mt-7 grid gap-3">
            @forelse ($slots as $slot)
                <article class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                    <p class="font-black text-[#263b2c]">{{ $slot->date->format('d M Y') }} · {{ substr($slot->start_time, 0, 5) }}-{{ substr($slot->end_time, 0, 5) }}</p>
                    <p class="mt-1 text-sm text-[#788278]">{{ __('Kapasitas') }} {{ $slot->capacity }} · {{ __('Terbook') }} {{ $slot->booked_count }}</p>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed p-10 text-center text-[#788278]">{{ __('Belum ada slot pickup.') }}</p>
            @endforelse
        </div>
    </section>
@endsection
