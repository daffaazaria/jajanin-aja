@extends('layouts.app')
@section('title', __('Kategori'))
@section('content')
<section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
<h1 class="text-3xl font-black text-[#263b2c]">{{ __('Kategori') }}</h1>
<form method="POST" action="{{ route('admin.categories.store') }}" class="mt-6 flex gap-3">@csrf<input type="text" name="name" required maxlength="100" placeholder="{{ __('Nama kategori') }}" class="w-full rounded-xl border-[#ddd9cf] px-4 py-3"><button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Tambah') }}</button></form>
<div class="mt-7 grid gap-3">@foreach ($categories as $category)<article class="flex items-center justify-between rounded-2xl border border-[#eeeae1] bg-white p-5"><p class="font-black text-[#263b2c]">{{ $category->name }} · {{ $category->menu_items_count }} menu</p><form method="POST" action="{{ route('admin.categories.destroy', $category) }}">@csrf @method('DELETE')<button class="text-sm font-bold text-red-600">{{ __('Hapus') }}</button></form></article>@endforeach</div>
<div class="mt-7">{{ $categories->links() }}</div>
</section>
@endsection
