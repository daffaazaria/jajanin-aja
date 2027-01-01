@extends('layouts.app')

@section('title', $ticket->subject)

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('admin.support.index') }}" class="text-sm font-bold text-[#849085] hover:text-[#263b2c]">
            ← {{ __('Semua tiket') }}
        </a>

        <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-[#263b2c]">{{ $ticket->subject }}</h1>
                <p class="mt-1 text-sm text-[#849085]">
                    {{ $ticket->user->name }} ({{ $ticket->user->email }})
                    · {{ \App\Models\SupportTicket::categories()[$ticket->category] ?? $ticket->category }}
                    · #{{ $ticket->id }}
                    · {{ $ticket->created_at->format('d M Y, H:i') }}
                </p>
                @if ($ticket->assignedAdmin)
                    <p class="mt-1 text-xs text-[#849085]">{{ __('Ditangani oleh') }}: {{ $ticket->assignedAdmin->name }}</p>
                @endif
            </div>

            {{-- Quick status change --}}
            <form method="POST" action="{{ route('admin.support.status', $ticket) }}" class="flex items-center gap-2">
                @csrf @method('PATCH')
                <select name="status" class="rounded-xl border border-[#eeeae1] px-3 py-2 text-sm">
                    @foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label)
                        <option value="{{ $val }}" @selected($ticket->status === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">
                    {{ __('Update') }}
                </button>
            </form>
        </div>

        @if (session('status'))
            <p class="mt-4 rounded-xl bg-green-50 px-4 py-3 text-sm font-bold text-green-800">{{ session('status') }}</p>
        @endif

        {{-- Original message --}}
        <div class="mt-6 rounded-2xl border border-[#eeeae1] bg-white p-5">
            <p class="text-sm font-bold text-[#263b2c]">{{ $ticket->user->name }}</p>
            <p class="mt-3 whitespace-pre-wrap text-sm text-[#44524a]">{{ $ticket->body }}</p>
        </div>

        {{-- Replies --}}
        @foreach ($ticket->replies as $reply)
            <div class="mt-4 rounded-2xl border p-5
                {{ $reply->is_staff ? 'border-[#263b2c]/20 bg-[#f4f7f4]' : 'border-[#eeeae1] bg-white' }}">
                <p class="text-sm font-bold text-[#263b2c]">
                    {{ $reply->user->name }}
                    @if ($reply->is_staff)
                        <span class="ml-2 rounded-full bg-[#263b2c] px-2 py-0.5 text-xs font-bold text-white">Staff</span>
                    @endif
                </p>
                <p class="mt-1 text-xs text-[#849085]">{{ $reply->created_at->format('d M Y, H:i') }}</p>
                <p class="mt-3 whitespace-pre-wrap text-sm text-[#44524a]">{{ $reply->body }}</p>
            </div>
        @endforeach

        {{-- Staff reply form --}}
        <form method="POST" action="{{ route('admin.support.reply', $ticket) }}" class="mt-6 grid gap-4">
            @csrf
            <div class="grid gap-2">
                <label class="text-sm font-bold text-[#263b2c]" for="body">{{ __('Balas sebagai staff') }}</label>
                <textarea id="body" name="body" required rows="4" maxlength="5000"
                    class="rounded-xl border border-[#eeeae1] px-4 py-3"></textarea>
                @error('body')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <select name="status" class="rounded-xl border border-[#eeeae1] px-3 py-2 text-sm">
                    <option value="">{{ __('Jangan ubah status') }}</option>
                    @foreach (['in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#263b2c] px-6 py-3 font-bold text-white">
                    {{ __('Kirim balasan') }}
                </button>
            </div>
        </form>
    </section>
@endsection
