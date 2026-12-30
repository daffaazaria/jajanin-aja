@extends('layouts.app')

@section('title', __('Chat pesanan'))

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="mb-8">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Percakapan') }}</p>
            <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Chat pesanan') }}</h1>
            <p class="mt-2 text-sm text-[#788278]">{{ __('Lihat semua percakapan pembeli dan restoran dari satu tempat.') }}</p>
        </div>

        <form method="GET" action="{{ route('orders.chat.inbox') }}" class="mb-6 flex gap-3">
            <label class="sr-only" for="chat-search">{{ __('Cari percakapan') }}</label>
            <input id="chat-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                placeholder="{{ __('Cari nomor pesanan, restoran, atau pembeli...') }}"
                class="w-full rounded-xl border-[#ddd9cf] px-4 py-3 text-sm focus:border-[#d96a34] focus:ring-[#d96a34]">
            <button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Cari') }}</button>
        </form>

        @if ($orders->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#d8ded5] bg-white px-6 py-12 text-center">
                <p class="font-bold text-[#263b2c]">{{ __('Belum ada percakapan.') }}</p>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Percakapan pesanan akan muncul setelah ada pesan.') }}</p>
            </div>
        @else
            <div class="grid gap-3">
                @foreach ($orders as $order)
                    @php
                        $latestMessage = $order->messages->first();
                        $counterpartName = auth()->user()->hasRole('seller') ? $order->user->name : $order->restaurant->name;
                    @endphp
                    <a href="{{ route('orders.chat', $order->order_number) }}" class="flex items-start justify-between gap-4 rounded-2xl border border-[#eeeae1] bg-white p-5 transition hover:border-[#d96a34] hover:shadow-sm">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h2 class="truncate font-black text-[#263b2c]">{{ $counterpartName }}</h2>
                                @if ($order->unread_messages_count > 0)
                                    <span class="shrink-0 rounded-full bg-[#d96a34] px-2 py-1 text-xs font-bold text-white">{{ $order->unread_messages_count }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs font-bold uppercase tracking-wide text-[#849085]">{{ $order->order_number }} · {{ $order->restaurant->name }}</p>
                            <p class="mt-2 truncate text-sm {{ $order->unread_messages_count > 0 ? 'font-bold text-[#405143]' : 'text-[#788278]' }}">
                                {{ $latestMessage ? $latestMessage->body : __('Belum ada pesan.') }}
                            </p>
                        </div>
                        <p class="shrink-0 text-xs text-[#849085]">
                            {{ $latestMessage ? $latestMessage->created_at->format('d M, H:i') : $order->created_at->format('d M, H:i') }}
                        </p>
                    </a>
                @endforeach
            </div>
            <div class="mt-7">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
