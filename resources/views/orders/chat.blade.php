@extends('layouts.app')

@section('title', __('Percakapan pesanan :order', ['order' => $order->order_number]))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('orders.chat.inbox') }}" class="text-sm font-bold text-[#d96a34]">← {{ __('Kembali ke chat') }}</a>
        <div class="mt-5 overflow-hidden rounded-2xl border border-[#eeeae1] bg-white">
            <header class="border-b border-[#eeeae1] p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-[#df7844]">{{ __('Percakapan pesanan :order', ['order' => $order->order_number]) }}</p>
                <h1 class="mt-1 text-xl font-black text-[#263b2c]">{{ $order->restaurant->name }}</h1>
                <p class="mt-1 text-sm text-[#788278]">{{ __('Chat antara pembeli dan pemilik restoran.') }}</p>
            </header>

            <div
                data-chat-messages
                data-messages-url="{{ route('orders.chat.messages', $order->order_number) }}"
                data-typing-url="{{ route('orders.chat.typing', $order->order_number) }}"
                data-typing-status-url="{{ route('orders.chat.typing-status', $order->order_number) }}"
                data-edit-url="{{ route('orders.chat.update', [$order->order_number, '__MESSAGE__']) }}"
                data-current-user-id="{{ auth()->id() }}"
                data-order-number="{{ $order->order_number }}"
                data-last-message-id="{{ $order->messages->last()?->id ?? 0 }}"
                data-status-restored="{{ __('Koneksi pulih. Pesan terbaru sudah dimuat.') }}"
                data-status-retry="{{ __('Pesan terbaru belum dapat dimuat. Mencoba lagi...') }}"
                class="grid min-h-64 max-h-[60vh] content-start gap-4 overflow-y-auto bg-[#fffdf8] p-5"
            >
                @forelse ($order->messages as $message)
                    <div class="flex {{ (int) $message->sender_id === (int) auth()->id() ? 'justify-end' : 'justify-start' }}">
                        <article class="max-w-[85%] rounded-2xl px-4 py-3 {{ (int) $message->sender_id === (int) auth()->id() ? 'bg-[#263b2c] text-white' : 'border border-[#eeeae1] bg-white text-[#26332b]' }}">
                            <p class="mb-1 text-xs font-bold {{ (int) $message->sender_id === (int) auth()->id() ? 'text-white/70' : 'text-[#849085]' }}">{{ $message->sender->name }} · {{ $message->created_at->format('d M, H:i') }}</p>
                            @if ($message->replyTo)
                                <div class="mb-2 rounded-lg bg-black/5 px-3 py-2 text-xs">
                                    <span class="font-bold">{{ $message->replyTo->sender->name }}</span>
                                    <span class="block truncate">{{ $message->replyTo->body ?? __('Gambar') }}</span>
                                </div>
                            @endif
                            @if ($message->deleted_at)
                                <p class="italic text-sm opacity-70">{{ __('Pesan telah dihapus.') }}</p>
                            @else
                                @if ($message->attachment_path)
                                    <img src="{{ Storage::url($message->attachment_path) }}" alt="{{ $message->attachment_name }}" class="mb-2 max-h-72 rounded-xl object-cover">
                                @endif
                                @if ($message->body)
                                    <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->body }}</p>
                                @endif
                                @if ($message->edited_at)
                                    <p class="mt-1 text-[10px] opacity-70">{{ __('Diedit') }}</p>
                                @endif
                                @if ((int) $message->sender_id === (int) auth()->id())
                                    <div class="mt-2 flex gap-2 text-[10px] font-bold opacity-80">
                                        <button type="button" data-edit-message="{{ $message->id }}" data-edit-body="{{ $message->body }}" class="hover:underline">{{ __('Edit') }}</button>
                                        <form method="POST" action="{{ route('orders.chat.destroy', [$order->order_number, $message]) }}">@csrf @method('DELETE')<button type="submit" class="hover:underline">{{ __('Hapus') }}</button></form>
                                    </div>
                                @else
                                    <button type="button" data-reply-message="{{ $message->id }}" class="mt-2 text-[10px] font-bold opacity-80 hover:underline">{{ __('Balas') }}</button>
                                @endif
                            @endif
                        </article>
                    </div>
                @empty
                    <p data-chat-empty class="self-center text-center text-sm text-[#788278]">{{ __('Belum ada pesan. Mulai percakapan tentang pesanan ini.') }}</p>
                @endforelse
            </div>
            <p data-chat-status role="status" aria-live="polite" class="border-t border-[#eeeae1] px-5 py-2 text-xs text-[#788278]">
                {{ __('Pesan diperbarui otomatis setiap beberapa detik.') }}
            </p>

            <form method="POST" action="{{ route('orders.chat.store', $order->order_number) }}" enctype="multipart/form-data" class="grid gap-3 border-t border-[#eeeae1] p-5">
                @csrf
                <label for="body" class="sr-only">{{ __('Tulis pesan') }}</label>
                <textarea id="body" name="body" rows="3" maxlength="2000" required placeholder="{{ __('Tulis pesan untuk pemilik resto atau pembeli...') }}"
                    class="rounded-xl border-[#ddd9cf] px-4 py-3 text-sm focus:border-[#d96a34] focus:ring-[#d96a34]">{{ old('body') }}</textarea>
                @error('body')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                <input type="hidden" name="reply_to_message_id" value="{{ old('reply_to_message_id') }}">
                <label for="attachment" class="text-xs font-bold text-[#405143]">{{ __('Lampirkan gambar') }}</label>
                <input id="attachment" type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="text-xs">
                @error('attachment')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                <button type="submit" class="justify-self-end rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Kirim pesan') }}</button>
            </form>
        </div>
        <template data-chat-message-template>
            <div class="flex" data-chat-message-row>
                <article class="max-w-[85%] rounded-2xl px-4 py-3" data-chat-message-bubble>
                    <p class="mb-1 text-xs font-bold" data-chat-message-meta></p>
                    <p class="whitespace-pre-wrap break-words text-sm leading-6" data-chat-message-body></p>
                    <p class="mb-2 truncate rounded-lg bg-black/5 px-3 py-2 text-xs" data-chat-message-reply hidden></p>
                    <img data-chat-message-image alt="" class="mb-2 max-h-72 rounded-xl object-cover" hidden>
                </article>
            </div>
        </template>
    </section>
    <dialog id="edit-message-dialog" class="rounded-2xl p-0" aria-modal="true" aria-labelledby="edit-dialog-title">
        <form method="POST" data-edit-form class="grid gap-4 p-6">
            @csrf @method('PATCH')
            <h2 id="edit-dialog-title" class="font-black text-[#263b2c]">{{ __('Edit pesan') }}</h2>
            <textarea name="body" required maxlength="2000" rows="4" class="rounded-xl border-[#ddd9cf] px-4 py-3"></textarea>
            <div class="flex justify-end gap-3"><button type="button" data-edit-close class="rounded-xl border px-4 py-2 text-sm font-bold">{{ __('Batal') }}</button><button type="submit" class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Simpan') }}</button></div>
        </form>
    </dialog>
@endsection
