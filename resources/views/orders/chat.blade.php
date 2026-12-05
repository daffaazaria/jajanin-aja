@extends('layouts.app')

@section('title', 'Chat · '.$order->order_number)

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ auth()->user()->hasRole('seller') ? route('seller.orders.index') : route('orders.show', $order->order_number) }}" class="text-sm font-bold text-[#d96a34]">← Kembali ke pesanan</a>
        <div class="mt-5 overflow-hidden rounded-2xl border border-[#eeeae1] bg-white">
            <header class="border-b border-[#eeeae1] p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-[#df7844]">Percakapan pesanan {{ $order->order_number }}</p>
                <h1 class="mt-1 text-xl font-black text-[#263b2c]">{{ $order->restaurant->name }}</h1>
                <p class="mt-1 text-sm text-[#788278]">Chat antara pembeli dan pemilik restoran.</p>
            </header>

            <div class="grid min-h-64 max-h-[60vh] content-start gap-4 overflow-y-auto bg-[#fffdf8] p-5">
                @forelse ($order->messages as $message)
                    <div class="flex {{ (int) $message->sender_id === (int) auth()->id() ? 'justify-end' : 'justify-start' }}">
                        <article class="max-w-[85%] rounded-2xl px-4 py-3 {{ (int) $message->sender_id === (int) auth()->id() ? 'bg-[#263b2c] text-white' : 'border border-[#eeeae1] bg-white text-[#26332b]' }}">
                            <p class="mb-1 text-xs font-bold {{ (int) $message->sender_id === (int) auth()->id() ? 'text-white/70' : 'text-[#849085]' }}">{{ $message->sender->name }} · {{ $message->created_at->format('d M, H:i') }}</p>
                            <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->body }}</p>
                        </article>
                    </div>
                @empty
                    <p class="self-center text-center text-sm text-[#788278]">Belum ada pesan. Mulai percakapan tentang pesanan ini.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('orders.chat.store', $order->order_number) }}" class="grid gap-3 border-t border-[#eeeae1] p-5">
                @csrf
                <label for="body" class="sr-only">Tulis pesan</label>
                <textarea id="body" name="body" rows="3" maxlength="2000" required placeholder="Tulis pesan untuk pemilik resto atau pembeli..."
                    class="rounded-xl border-[#ddd9cf] px-4 py-3 text-sm focus:border-[#d96a34] focus:ring-[#d96a34]">{{ old('body') }}</textarea>
                @error('body')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                <button type="submit" class="justify-self-end rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">Kirim pesan</button>
            </form>
        </div>
    </section>
@endsection
