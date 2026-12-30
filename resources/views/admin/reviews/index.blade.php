@extends('layouts.app')
@section('title', __('Moderasi ulasan'))
@section('content')
<section class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
<h1 class="text-3xl font-black text-[#263b2c]">{{ __('Moderasi ulasan') }}</h1>
<div class="mt-7 grid gap-3">@forelse ($reports as $report)<article class="rounded-2xl border border-[#eeeae1] bg-white p-5"><p class="font-black text-[#263b2c]">{{ $report->review->restaurant->name }} · {{ $report->review->rating }} ★</p><p class="mt-2 text-sm text-[#788278]">{{ $report->review->comment }}</p><p class="mt-2 text-xs text-[#849085]">{{ __('Dilaporkan oleh') }} {{ $report->user->name }} · {{ $report->reason }}</p><form method="POST" action="{{ route('admin.reviews.resolve', $report) }}" class="mt-4 flex flex-wrap gap-3">@csrf @method('PATCH')<select name="action" required class="rounded-xl border-[#ddd9cf] px-3 py-2"><option value="keep">{{ __('Pertahankan') }}</option><option value="hide">{{ __('Sembunyikan') }}</option></select><input type="text" name="reason" maxlength="500" placeholder="{{ __('Alasan') }}" class="rounded-xl border-[#ddd9cf] px-3 py-2"><button type="submit" class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Proses') }}</button></form></article>@empty<p class="rounded-2xl border border-dashed p-10 text-center text-[#788278]">{{ __('Tidak ada laporan ulasan.') }}</p>@endforelse</div>
<div class="mt-7">{{ $reports->links() }}</div>
</section>
@endsection
