@extends('layouts.app')

@section('title', __('Pilihan menu'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('seller.menu-items.index') }}" class="text-sm font-bold text-[#d96a34]">← {{ __('Kembali ke menu') }}</a>
        <h1 class="mt-5 text-3xl font-black text-[#263b2c]">{{ __('Pilihan/varian') }} · {{ $menuItem->name }}</h1>
        <form method="POST" action="{{ route('seller.menu-options.store', $menuItem) }}" class="mt-7 grid gap-4 rounded-2xl border border-[#eeeae1] bg-white p-6 sm:grid-cols-2">
            @csrf
            <label class="grid gap-2 text-sm font-bold">{{ __('Jenis') }}
                <select name="type" required class="rounded-xl border-[#ddd9cf] px-4 py-3">
                    <option value="variant">{{ __('Varian') }}</option>
                    <option value="addon">{{ __('Add-on') }}</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Nama grup varian') }}
                <input type="text" name="group_name" maxlength="100" placeholder="{{ __('Contoh: Level pedas') }}" class="rounded-xl border-[#ddd9cf] px-4 py-3">
            </label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Nama pilihan') }}
                <input type="text" name="name" required maxlength="100" class="rounded-xl border-[#ddd9cf] px-4 py-3">
            </label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Tambahan harga') }}
                <input type="number" name="price_adjustment" value="0" step="1" class="rounded-xl border-[#ddd9cf] px-4 py-3">
            </label>
            <label class="flex items-center gap-2 text-sm font-bold">
                <input type="checkbox" name="is_available" value="1" checked>
                {{ __('Tersedia') }}
            </label>
            <button type="submit" class="self-end rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Tambah pilihan') }}</button>
        </form>

        <div class="mt-7 grid gap-3">
            @forelse ($options as $option)
                <article class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                    <form method="POST" action="{{ route('seller.menu-options.update', [$menuItem, $option]) }}" class="grid gap-3 sm:grid-cols-[1fr_160px_120px_auto]">
                        @csrf @method('PATCH')
                        <input type="text" name="name" value="{{ $option->name }}" required maxlength="100" class="rounded-xl border-[#ddd9cf] px-3 py-2 text-sm">
                        <input type="number" name="price_adjustment" value="{{ (int) $option->price_adjustment }}" step="1" class="rounded-xl border-[#ddd9cf] px-3 py-2 text-sm">
                        <label class="flex items-center gap-2 text-xs font-bold">
                            <input type="checkbox" name="is_available" value="1" @checked($option->is_available)>
                            {{ __('Tersedia') }}
                        </label>
                        <button type="submit" class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Simpan') }}</button>
                    </form>
                    <p class="mt-2 text-xs text-[#849085]">{{ $option->type }} · {{ $option->group_name ?? '-' }}</p>
                    <form method="POST" action="{{ route('seller.menu-options.destroy', [$menuItem, $option]) }}" class="mt-3 text-right">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs font-bold text-red-600">{{ __('Hapus') }}</button>
                    </form>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed p-10 text-center text-[#788278]">{{ __('Belum ada pilihan/varian.') }}</p>
            @endforelse
        </div>
    </section>
@endsection
