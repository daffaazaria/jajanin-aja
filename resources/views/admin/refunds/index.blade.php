@extends('layouts.app')

@section('title', __('Permintaan refund'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Permintaan refund') }}</h1>
        <div class="mt-7 grid gap-4">
            @forelse ($refunds as $refund)
                <article class="rounded-2xl border border-[#eeeae1] bg-white p-5">
                    <p class="text-xs font-bold uppercase text-[#849085]">{{ $refund->order->order_number }} · {{ $refund->status }}</p>
                    <p class="mt-2 font-black text-[#263b2c]">{{ $refund->user->name }} · Rp{{ number_format((float) $refund->amount, 0, ',', '.') }}</p>
                    <p class="mt-2 text-sm text-[#788278]">{{ $refund->reason }}</p>
                    @if ($refund->status === 'pending')
                        <div class="mt-4 flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('admin.refunds.approve', $refund) }}">
                                @csrf @method('PATCH')
                                <button class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Setujui refund') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.refunds.reject', $refund) }}" class="flex gap-2">
                                @csrf @method('PATCH')
                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan tolak') }}" class="rounded-xl border-[#ddd9cf] px-3 py-2 text-sm">
                                <button class="rounded-xl border border-red-300 px-4 py-2 text-sm font-bold text-red-700">{{ __('Tolak refund') }}</button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl border border-dashed p-10 text-center text-[#788278]">{{ __('Belum ada permintaan refund.') }}</p>
            @endforelse
        </div>
        <div class="mt-7">{{ $refunds->links() }}</div>
    </section>
@endsection
