@extends('layouts.app')

@section('title', __('Tiket Dukungan'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="flex items-center justify-between">
            <h1 class="text-3xl font-black text-[#263b2c]">{{ __('Tiket dukungan') }}</h1>
            <a href="{{ route('support.create') }}" class="rounded-xl bg-[#263b2c] px-5 py-2.5 text-sm font-bold text-white">
                {{ __('+ Tiket baru') }}
            </a>
        </div>

        @if (session('status'))
            <p class="mt-4 rounded-xl bg-green-50 px-4 py-3 text-sm font-bold text-green-800">{{ session('status') }}</p>
        @endif

        <div class="mt-6 grid gap-4">
            @forelse ($tickets as $ticket)
                <a href="{{ route('support.show', $ticket) }}"
                   class="block rounded-2xl border border-[#eeeae1] bg-white p-5 hover:border-[#263b2c]/30">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-bold text-[#263b2c]">{{ $ticket->subject }}</p>
                            <p class="mt-1 text-sm text-[#849085]">
                                {{ SupportTicket::categories()[$ticket->category] ?? $ticket->category }}
                                · {{ $ticket->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold
                            {{ $ticket->status === 'resolved' ? 'bg-green-100 text-green-800'
                                : ($ticket->status === 'closed' ? 'bg-gray-100 text-gray-700'
                                : ($ticket->status === 'in_progress' ? 'bg-blue-100 text-blue-800'
                                : 'bg-yellow-100 text-yellow-800')) }}">
                            {{ $ticket->status }}
                        </span>
                    </div>
                </a>
            @empty
                <p class="rounded-2xl border border-dashed p-10 text-center text-[#788278]">
                    {{ __('Belum ada tiket. Butuh bantuan?') }}
                    <a href="{{ route('support.create') }}" class="font-bold text-[#263b2c] underline">{{ __('Buat tiket') }}</a>
                </p>
            @endforelse
        </div>

        <div class="mt-6">{{ $tickets->links() }}</div>
    </section>
@endsection
