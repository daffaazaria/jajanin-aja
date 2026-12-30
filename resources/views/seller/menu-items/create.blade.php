@extends('layouts.app')

@section('title', __('Tambah menu'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('seller.menu-items.index') }}" class="text-sm font-bold text-[#d96a34]">← {{ __('Kembali ke menu') }}</a>
        <div class="mt-5 rounded-2xl border border-[#eeeae1] bg-white p-6 sm:p-8">
            <h1 class="text-2xl font-black text-[#263b2c]">{{ __('Tambah menu') }}</h1>
            <form method="POST" action="{{ route('seller.menu-items.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5">
                @csrf
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Restoran') }}
                    <select name="restaurant_id" required class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                        @foreach ($restaurants as $restaurant)
                            <option value="{{ $restaurant->id }}" @selected(old('restaurant_id') == $restaurant->id)>{{ $restaurant->name }}</option>
                        @endforeach
                    </select>
                    @error('restaurant_id')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Nama menu') }}
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                    @error('name')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Kategori') }}
                    <select name="category_id" class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                        <option value="">{{ __('Menu lainnya') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Deskripsi') }}
                    <textarea name="description" rows="3" maxlength="1000" class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">{{ old('description') }}</textarea>
                    @error('description')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Foto menu') }}
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Harga (Rp)') }}
                    <input type="number" name="price" value="{{ old('price') }}" required min="1" step="1" class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                    @error('price')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="flex items-center gap-3 text-sm font-bold text-[#405143]">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', true)) class="rounded border-[#ddd9cf] text-[#263b2c]">
                    {{ __('Tersedia untuk dipesan') }}
                </label>
                <label class="grid gap-2 text-sm font-bold text-[#405143]">{{ __('Stok') }}
                    <input type="number" name="stock" value="{{ old('stock') }}" min="0" max="100000" placeholder="{{ __('Kosongkan untuk stok tak terbatas') }}" class="rounded-xl border-[#ddd9cf] px-4 py-3 font-normal">
                    @error('stock')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 font-bold text-white">{{ __('Simpan menu') }}</button>
            </form>
        </div>
    </section>
@endsection
