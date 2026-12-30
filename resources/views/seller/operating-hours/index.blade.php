@extends('layouts.app')

@section('title', __('Jam operasional'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Jam operasional') }} · {{ $restaurant->name }}</h1>
        <form method="POST" action="{{ route('seller.restaurants.hours.update', $restaurant) }}" class="mt-7 grid gap-3">
            @csrf
            @foreach (['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $day => $name)
                @php($hour = $hours->get($day))
                <article class="grid gap-3 rounded-2xl border border-[#eeeae1] bg-white p-5 sm:grid-cols-[120px_1fr_1fr_120px]">
                    <p class="font-black text-[#263b2c]">{{ __($name) }}</p>
                    <input type="time" name="hours[{{ $day }}][open_time]" value="{{ old('hours.'.$day.'.open_time', $hour?->open_time ? substr($hour->open_time, 0, 5) : '') }}" class="rounded-xl border-[#ddd9cf] px-3 py-2">
                    <input type="time" name="hours[{{ $day }}][close_time]" value="{{ old('hours.'.$day.'.close_time', $hour?->close_time ? substr($hour->close_time, 0, 5) : '') }}" class="rounded-xl border-[#ddd9cf] px-3 py-2">
                    <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="hours[{{ $day }}][is_closed]" value="1" @checked(old('hours.'.$day.'.is_closed', $hour?->is_closed ?? false))> {{ __('Tutup') }}</label>
                </article>
            @endforeach
            <button type="submit" class="justify-self-start rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Simpan jam') }}</button>
        </form>
    </section>
@endsection
