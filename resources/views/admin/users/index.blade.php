@extends('layouts.app')
@section('title', __('User management'))
@section('content')
<section class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
<h1 class="text-3xl font-black text-[#263b2c]">{{ __('User management') }}</h1>
<form method="GET" class="mt-6 flex gap-3"><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Cari nama/email') }}" class="w-full rounded-xl border-[#ddd9cf] px-4 py-3"><select name="role" class="rounded-xl border-[#ddd9cf] px-4 py-3"><option value="">{{ __('Semua role') }}</option>@foreach(['buyer','seller','admin'] as $role)<option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $role }}</option>@endforeach</select><button type="submit" class="rounded-xl bg-[#263b2c] px-5 py-3 text-sm font-bold text-white">{{ __('Cari') }}</button></form>
<div class="mt-7 grid gap-3">@foreach ($users as $user)<article class="rounded-2xl border border-[#eeeae1] bg-white p-5"><div class="flex flex-wrap items-center justify-between gap-4"><div><p class="font-black text-[#263b2c]">{{ $user->name }} · {{ $user->role }}</p><p class="mt-1 text-sm text-[#788278]">{{ $user->email }}</p></div>@if ($user->is_suspended)<form method="POST" action="{{ route('admin.users.unsuspend', $user) }}">@csrf @method('PATCH')<button class="rounded-xl bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">{{ __('Aktifkan') }}</button></form>@else<form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="flex gap-2">@csrf @method('PATCH')<input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan suspend') }}" class="rounded-xl border-[#ddd9cf] px-3 py-2 text-sm"><button class="rounded-xl border border-red-300 px-4 py-2 text-sm font-bold text-red-700">{{ __('Suspend') }}</button></form>@endif</div></article>@endforeach</div>
<div class="mt-7">{{ $users->links() }}</div>
</section>
@endsection
