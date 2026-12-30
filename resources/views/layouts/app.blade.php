<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('Jajanin Aja - pesan makanan lokal dan ambil langsung di restoran.') }}">
    <meta property="og:title" content="@yield('title', 'Jajanin Aja') · Jajanin Aja">
    <meta property="og:description" content="{{ __('Pesan makanan lokal dan ambil langsung di restoran.') }}">
    <meta property="og:type" content="website">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#263b2c">
    <title>@yield('title', 'Jajanin Aja') · Jajanin Aja</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fffdf8] text-[#26332b] antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-[#263b2c] focus:px-4 focus:py-3 focus:text-white">
        {{ __('Lewati ke konten') }}
    </a>
    <header class="border-b border-[#e9e5dc] bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-5 sm:px-8">
            <a href="{{ route('restaurants.index') }}" class="flex items-center gap-3" aria-label="Jajanin Aja, beranda">
                <span class="grid size-11 place-items-center rounded-2xl bg-[#e8f2e7] text-2xl">🍽️</span>
                <span>
                    <span class="block text-xl font-black tracking-tight text-[#23372b]">jajanin<span class="text-[#e77a42]">aja</span></span>
                    <span class="block text-xs font-medium text-[#788278]">{{ __('Jajan lokal, ambil langsung') }}</span>
                </span>
            </a>
            <button type="button" data-mobile-menu-button aria-controls="mobile-menu" aria-expanded="false" class="grid size-11 place-items-center rounded-xl border border-[#dfe7db] text-xl lg:hidden">
                <span aria-hidden="true">☰</span><span class="sr-only">{{ __('Buka menu') }}</span>
            </button>
            <div class="hidden items-center gap-2 lg:flex">
                <form method="POST" action="{{ route('language.update') }}" class="flex items-center gap-1 rounded-full bg-[#f7f3e9] p-1" aria-label="{{ __('Pilih bahasa') }}">
                    @csrf
                    <button type="submit" name="locale" value="id" aria-pressed="{{ app()->isLocale('id') ? 'true' : 'false' }}"
                        class="rounded-full px-2.5 py-1.5 text-xs font-bold {{ app()->isLocale('id') ? 'bg-white text-[#263b2c] shadow-sm' : 'text-[#788278]' }}">
                        ID
                    </button>
                    <button type="submit" name="locale" value="en" aria-pressed="{{ app()->isLocale('en') ? 'true' : 'false' }}"
                        class="rounded-full px-2.5 py-1.5 text-xs font-bold {{ app()->isLocale('en') ? 'bg-white text-[#263b2c] shadow-sm' : 'text-[#788278]' }}">
                        EN
                    </button>
                </form>
                @auth
                    <a href="{{ route('notifications.index') }}" data-unread-count="{{ $unreadNotificationCount }}" class="relative rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                        {{ __('Notifikasi') }}
                        @if ($unreadNotificationCount > 0)
                            <span class="absolute -right-1 -top-1 grid size-5 place-items-center rounded-full bg-[#d96a34] text-[10px] text-white">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('profile.show') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                        {{ __('Profil') }}
                    </a>
                    @if (auth()->user()->hasRole('buyer'))
                        <a href="{{ route('orders.chat.inbox') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Chat') }}
                        </a>
                        <a href="{{ route('orders.index') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Pesanan') }}
                        </a>
                        <a href="{{ route('cart.index') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Keranjang') }}
                        </a>
                        <a href="{{ route('favorites.index') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Favorit') }}
                        </a>
                        <a href="{{ route('restaurant-favorites.index') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Resto favorit') }}
                        </a>
                    @endif
                    @if (auth()->user()->hasRole('seller'))
                        <a href="{{ route('orders.chat.inbox') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Chat') }}
                        </a>
                        <a href="{{ route('seller.dashboard') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Seller Center') }}
                        </a>
                        <a href="{{ route('seller.coupons.index') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Promo') }}
                        </a>
                    @elseif (auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            Dashboard
                        </a>
                        <a href="{{ route('admin.restaurants.index') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                            {{ __('Review resto') }}
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">
                            {{ __('Keluar') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-full px-3 py-2 text-sm font-bold text-[#657261] hover:bg-[#f7f3e9]">
                        {{ __('Masuk') }}
                    </a>
                    <a href="{{ route('register.restaurant') }}" class="rounded-full border border-[#dfe7db] px-3 py-2 text-sm font-bold text-[#405143] hover:border-[#d96a34]">
                        {{ __('Daftar Restoran') }}
                    </a>
                    <a href="{{ route('register') }}" class="rounded-full bg-[#263b2c] px-4 py-2 text-sm font-bold text-white">
                        {{ __('Daftar') }}
                    </a>
                @endauth
            </div>
        </div>
        <div id="mobile-menu" data-mobile-menu class="hidden border-t border-[#e9e5dc] bg-white px-5 py-4 lg:hidden">
            <div class="grid gap-2">
                <a href="{{ route('restaurants.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Restoran') }}</a>
                @auth
                    <a href="{{ route('notifications.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Notifikasi') }}</a>
                    <a href="{{ route('profile.show') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Profil') }}</a>
                    @if (auth()->user()->hasRole('buyer'))
                        <a href="{{ route('orders.chat.inbox') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Chat') }}</a>
                        <a href="{{ route('orders.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Pesanan') }}</a>
                        <a href="{{ route('cart.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Keranjang') }}</a>
                        <a href="{{ route('favorites.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Favorit') }}</a>
                        <a href="{{ route('restaurant-favorites.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Resto favorit') }}</a>
                    @elseif (auth()->user()->hasRole('seller'))
                        <a href="{{ route('seller.dashboard') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Seller Center') }}</a>
                        <a href="{{ route('seller.coupons.index') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Promo') }}</a>
                    @elseif (auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">Dashboard</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf<button type="submit" class="w-full rounded-xl bg-[#263b2c] px-4 py-3 text-sm font-bold text-white">{{ __('Keluar') }}</button></form>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl px-3 py-3 text-sm font-bold hover:bg-[#f7f3e9]">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-[#263b2c] px-3 py-3 text-center text-sm font-bold text-white">{{ __('Daftar') }}</a>
                    <a href="{{ route('register.restaurant') }}" class="rounded-xl border px-3 py-3 text-center text-sm font-bold">{{ __('Daftar Restoran') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1">
        @if (session('status'))
            <div class="mx-auto mt-5 max-w-7xl px-5 sm:px-8" role="status">
                <p class="rounded-xl bg-[#e7f2e4] px-4 py-3 text-sm font-semibold text-[#456640]">{{ session('status') }}</p>
            </div>
        @endif
        @error('cart')
            <div class="mx-auto mt-5 max-w-7xl px-5 sm:px-8" role="alert">
                <p class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ $message }}</p>
            </div>
        @enderror
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-[#e9e5dc] bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-7 text-sm text-[#788278] sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <span>{{ __('Jajanin Aja · Temukan makanan favoritmu.') }}</span>
            <span>{{ __('Semua pesanan diambil langsung di restoran.') }}</span>
            <span><a href="{{ route('privacy') }}" class="hover:underline">{{ __('Kebijakan privasi') }}</a> · <a href="{{ route('terms') }}" class="hover:underline">{{ __('Syarat layanan') }}</a> · <a href="{{ route('help') }}" class="hover:underline">{{ __('Pusat bantuan') }}</a></span>
        </div>
    </footer>
</body>
</html>
