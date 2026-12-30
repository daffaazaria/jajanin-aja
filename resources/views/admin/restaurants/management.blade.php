@extends('layouts.app')
@section('title', __('Kelola restoran'))
@section('content')
<section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
<h1 class="text-3xl font-black text-[#263b2c]">{{ __('Kelola restoran') }}</h1>
<div class="mt-7 grid gap-3">@foreach ($restaurants as $restaurant)<article class="rounded-2xl border border-[#eeeae1] bg-white p-5"><div class="flex flex-wrap items-center justify-between gap-4"><div><p class="font-black text-[#263b2c]">{{ $restaurant->name }}</p><p class="mt-1 text-sm text-[#788278]">{{ $restaurant->owner?->name }} · {{ $restaurant->owner?->email }}</p></div>@if ($restaurant->is_suspended)<form method="POST" action="{{ route('admin.restaurants.unsuspend', $restaurant) }}">@csrf @method('PATCH')<button class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Aktifkan') }}</button></form>@else<form method="POST" action="{{ route('admin.restaurants.suspend', $restaurant) }}" class="flex gap-2">@csrf @method('PATCH')<input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan suspend') }}" class="rounded-xl border-[#ddd9cf] px-3 py-2 text-sm"><button class="rounded-xl border border-red-300 px-4 py-2 text-sm font-bold text-red-700">{{ __('Suspend') }}</button></form>@endif</div></article>@endforeach</div>
<div class="mt-7">{{ $restaurants->links() }}</div>
</section>
@endsection
