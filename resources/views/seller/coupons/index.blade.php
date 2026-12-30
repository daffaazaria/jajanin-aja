@extends('layouts.app')

@section('title', __('Promo restoran'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Promo restoran') }}</h1>
        <form method="POST" action="{{ route('seller.coupons.store') }}" class="mt-7 grid gap-4 rounded-2xl border border-[#eeeae1] bg-white p-6 sm:grid-cols-2">
            @csrf
            <label class="grid gap-2 text-sm font-bold">{{ __('Restoran') }}<select name="restaurant_id" required class="rounded-xl border-[#ddd9cf] px-3 py-3">@foreach($restaurants as $restaurant)<option value="{{ $restaurant->id }}">{{ $restaurant->name }}</option>@endforeach</select></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Kode') }}<input type="text" name="code" required maxlength="32" class="rounded-xl border-[#ddd9cf] px-3 py-3 uppercase"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Nama promo') }}<input type="text" name="name" required maxlength="255" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Jenis') }}<select name="type" required class="rounded-xl border-[#ddd9cf] px-3 py-3"><option value="percent">{{ __('Persen') }}</option><option value="fixed">{{ __('Nominal') }}</option></select></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Nilai') }}<input type="number" name="value" required min="0.01" step="0.01" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Minimal pembelian') }}<input type="number" name="min_purchase" value="0" min="0" step="1" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Maksimal diskon') }}<input type="number" name="max_discount" min="0" step="1" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Batas penggunaan') }}<input type="number" name="usage_limit" min="1" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Batas per pengguna') }}<input type="number" name="per_user_limit" min="1" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Mulai') }}<input type="datetime-local" name="starts_at" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <label class="grid gap-2 text-sm font-bold">{{ __('Berakhir') }}<input type="datetime-local" name="expires_at" class="rounded-xl border-[#ddd9cf] px-3 py-3"></label>
            <button type="submit" class="self-end rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Tambah promo') }}</button>
        </form>
        <div class="mt-7 grid gap-3">
            @forelse ($coupons as $coupon)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#eeeae1] bg-white p-5">
                    <div><p class="font-black text-[#263b2c]">{{ $coupon->code }} · {{ $coupon->name }}</p><p class="mt-1 text-sm text-[#788278]">{{ $coupon->restaurant->name }} · {{ $coupon->type }} {{ $coupon->value }}</p></div>
                    <form method="POST" action="{{ route('seller.coupons.destroy', $coupon) }}">@csrf @method('DELETE')<button class="text-sm font-bold text-red-600">{{ __('Hapus') }}</button></form>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed p-10 text-center text-[#788278]">{{ __('Belum ada promo.') }}</p>
            @endforelse
        </div>
        <div class="mt-7">{{ $coupons->links() }}</div>
    </section>
@endsection
