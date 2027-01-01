@extends('layouts.app')

@section('title', __('Buat Tiket Dukungan'))

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Buat tiket dukungan') }}</h1>
        <p class="mt-2 text-[#788278]">{{ __('Jelaskan masalah yang kamu alami dan tim kami akan membantu secepatnya.') }}</p>

        <form method="POST" action="{{ route('support.store') }}" class="mt-8 grid gap-5">
            @csrf

            <div class="grid gap-2">
                <label class="text-sm font-bold text-[#263b2c]" for="subject">{{ __('Judul') }}</label>
                <input id="subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="255"
                    class="rounded-xl border border-[#eeeae1] px-4 py-3 @error('subject') border-red-400 @enderror">
                @error('subject')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label class="text-sm font-bold text-[#263b2c]" for="category">{{ __('Kategori') }}</label>
                <select id="category" name="category" required
                    class="rounded-xl border border-[#eeeae1] px-4 py-3 @error('category') border-red-400 @enderror">
                    <option value="">{{ __('Pilih kategori') }}</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label class="text-sm font-bold text-[#263b2c]" for="body">{{ __('Deskripsi masalah') }}</label>
                <textarea id="body" name="body" required rows="6" maxlength="5000"
                    class="rounded-xl border border-[#eeeae1] px-4 py-3 @error('body') border-red-400 @enderror">{{ old('body') }}</textarea>
                @error('body')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="rounded-xl bg-[#263b2c] px-6 py-3 font-bold text-white">
                {{ __('Kirim tiket') }}
            </button>
        </form>
    </section>
@endsection
