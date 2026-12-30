@extends('layouts.app')

@section('title', __('Notifikasi'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#df7844]">{{ __('Aktivitas') }}</p>
                <h1 class="mt-2 text-3xl font-black text-[#263b2c]">{{ __('Notifikasi') }}</h1>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Pembayaran, status pesanan, dan pesan baru muncul di sini.') }}</p>
            </div>
            <a href="{{ route('notifications.preferences') }}" class="rounded-xl border border-[#ddd9cf] px-4 py-2.5 text-sm font-bold text-[#405143]">{{ __('Preferensi') }}</a>
            @if ($notifications->whereNull('read_at')->isNotEmpty())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-xl border border-[#ddd9cf] px-4 py-2.5 text-sm font-bold text-[#405143]">{{ __('Tandai semua dibaca') }}</button>
                </form>
            @endif
            <button type="button" data-browser-notification class="mt-6 rounded-xl border border-[#ddd9cf] px-4 py-2.5 text-sm font-bold text-[#405143]">{{ __('Aktifkan notifikasi browser') }}</button>
        </div>

        @if ($notifications->isEmpty())
            <div class="mt-7 rounded-2xl border border-dashed border-[#d8ded5] bg-white px-6 py-12 text-center">
                <p class="font-bold text-[#263b2c]">{{ __('Belum ada notifikasi.') }}</p>
                <p class="mt-2 text-sm text-[#788278]">{{ __('Aktivitas pesanan dan chatmu akan muncul di sini.') }}</p>
            </div>
        @else
            <div class="mt-7 grid gap-3">
                @foreach ($notifications as $notification)
                    @php
                        $data = $notification->data;
                    @endphp
                    <article class="rounded-2xl border border-[#eeeae1] bg-white p-5 {{ $notification->read_at ? '' : 'border-l-4 border-l-[#d96a34]' }}">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="font-black text-[#263b2c]">{{ $data['title'] ?? __('Notifikasi') }}</p>
                                <p class="mt-2 text-sm leading-6 text-[#788278]">{{ $data['message'] ?? '' }}</p>
                                <p class="mt-3 text-xs text-[#849085]">{{ $notification->created_at->format('d M Y, H:i') }}</p>
                            </div>
                            @if (! $notification->read_at)
                                <span class="shrink-0 rounded-full bg-[#d96a34] px-2 py-1 text-[10px] font-bold text-white">{{ __('Baru') }}</span>
                            @endif
                        </div>
                        @if (($data['url'] ?? null))
                            @if ($notification->read_at)
                                <a href="{{ $data['url'] }}" class="mt-4 inline-flex text-sm font-bold text-[#d96a34]">{{ __('Buka detail') }} →</a>
                            @else
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="mt-4">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm font-bold text-[#d96a34]">{{ __('Buka detail') }} →</button>
                                </form>
                            @endif
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="mt-7">{{ $notifications->links() }}</div>
        @endif
    </section>
@endsection
