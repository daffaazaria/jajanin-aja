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
                <span class="grid size-11 place-items-center rounded-2xl bg-[#e8f2e7] text-2xl" aria-hidden="true">🍽️</span>
                <span>
                    <span class="block text-xl font-black tracking-tight text-[#23372b]">jajanin<span class="text-[#e77a42]">aja</span></span>
                    <span class="block text-xs font-medium text-[#788278]">{{ __('Jajan lokal, ambil langsung') }}</span>
                </span>
            </a>

            <div class="flex items-center gap-2">
                {{-- Language toggle — visible on sm+ --}}
                <form method="POST" action="{{ route('language.update') }}" class="hidden items-center gap-1 rounded-full bg-[#f7f3e9] p-1 sm:flex" aria-label="{{ __('Pilih bahasa') }}">
                    @csrf
                    <button type="submit" name="locale" value="id" aria-pressed="{{ app()->isLocale('id') ? 'true' : 'false' }}"
                        class="rounded-full px-2.5 py-1.5 text-xs font-bold {{ app()->isLocale('id') ? 'bg-white text-[#263b2c] shadow-sm' : 'text-[#788278]' }}">ID</button>
                    <button type="submit" name="locale" value="en" aria-pressed="{{ app()->isLocale('en') ? 'true' : 'false' }}"
                        class="rounded-full px-2.5 py-1.5 text-xs font-bold {{ app()->isLocale('en') ? 'bg-white text-[#263b2c] shadow-sm' : 'text-[#788278]' }}">EN</button>
                </form>

                {{-- Notification bell --}}
                @auth
                    <a href="{{ route('notifications.index') }}" data-unread-count="{{ $unreadNotificationCount }}"
                        class="relative grid size-10 place-items-center rounded-xl border border-[#dfe7db] hover:bg-[#f7f3e9]"
                        aria-label="{{ $unreadNotificationCount > 0 ? __(':count notifikasi belum dibaca', ['count' => $unreadNotificationCount]) : __('Notifikasi') }}">
                        <span aria-hidden="true">🔔</span>
                        @if ($unreadNotificationCount > 0)
                            <span class="absolute -right-1 -top-1 grid size-5 place-items-center rounded-full bg-[#d96a34] text-[10px] text-white" aria-hidden="true">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                        @endif
                    </a>
                @endauth

                {{-- Hamburger + dropdown — anchor is this relative wrapper --}}
                <div class="relative">
                    <button type="button" data-mobile-menu-button aria-controls="mobile-menu" aria-expanded="false" aria-haspopup="true"
                        class="grid size-10 place-items-center rounded-xl border border-[#dfe7db] hover:bg-[#f7f3e9]">
                        <span aria-hidden="true">☰</span>
                        <span class="sr-only">{{ __('Buka menu') }}</span>
                    </button>

                    {{-- Popover: right-0 = sejajar kanan tombol, top-full = tepat bawah tombol --}}
                    <div id="mobile-menu" data-mobile-menu
                        class="absolute right-0 top-full z-50 mt-3 hidden w-56 rounded-2xl border border-[#eeeae1] bg-white py-2 shadow-xl">

                        <nav class="grid" aria-label="{{ __('Menu utama') }}">
                            @auth
                                <p class="truncate px-4 pb-1 pt-1 text-xs font-bold text-[#849085]">{{ auth()->user()->name }}</p>
                                <div class="mx-4 mb-1 border-t border-[#eeeae1]"></div>
                            @endauth

                            <a href="{{ route('restaurants.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Restoran') }}</a>

                            @auth
                                <a href="{{ route('profile.show') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Profil') }}</a>
                                @if (auth()->user()->hasRole('buyer'))
                                    <a href="{{ route('orders.chat.inbox') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Chat') }}</a>
                                    <a href="{{ route('orders.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Pesanan') }}</a>
                                    <a href="{{ route('cart.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Keranjang') }}</a>
                                    <a href="{{ route('favorites.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Favorit') }}</a>
                                    <a href="{{ route('restaurant-favorites.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Resto favorit') }}</a>
                                    <a href="{{ route('support.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Bantuan') }}</a>
                                @elseif (auth()->user()->hasRole('seller'))
                                    <a href="{{ route('seller.dashboard') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Seller Center') }}</a>
                                    <a href="{{ route('orders.chat.inbox') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Chat') }}</a>
                                    <a href="{{ route('seller.coupons.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Promo') }}</a>
                                    <a href="{{ route('support.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Bantuan') }}</a>
                                @elseif (auth()->user()->hasRole('admin'))
                                    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">Dashboard</a>
                                    <a href="{{ route('admin.restaurants.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Review resto') }}</a>
                                    <a href="{{ route('admin.reports.transactions') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Laporan') }}</a>
                                    <a href="{{ route('admin.support.index') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Tiket') }}</a>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Masuk') }}</a>
                                <a href="{{ route('register') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Daftar') }}</a>
                                <a href="{{ route('register.restaurant') }}" class="px-4 py-2 text-sm font-bold text-[#263b2c] hover:bg-[#f7f3e9]">{{ __('Daftar Restoran') }}</a>
                            @endauth
                        </nav>

                        {{-- Language toggle for xs screens --}}
                        <form method="POST" action="{{ route('language.update') }}" class="mt-1 flex items-center gap-1 border-t border-[#eeeae1] px-4 pt-2 sm:hidden" aria-label="{{ __('Pilih bahasa') }}">
                            @csrf
                            <button type="submit" name="locale" value="id" aria-pressed="{{ app()->isLocale('id') ? 'true' : 'false' }}"
                                class="rounded-full px-2.5 py-1 text-xs font-bold {{ app()->isLocale('id') ? 'bg-[#263b2c] text-white' : 'text-[#788278]' }}">ID</button>
                            <button type="submit" name="locale" value="en" aria-pressed="{{ app()->isLocale('en') ? 'true' : 'false' }}"
                                class="rounded-full px-2.5 py-1 text-xs font-bold {{ app()->isLocale('en') ? 'bg-[#263b2c] text-white' : 'text-[#788278]' }}">EN</button>
                        </form>

                        @auth
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-[#eeeae1] pt-1">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 text-left text-sm font-bold text-red-600 hover:bg-red-50">{{ __('Keluar') }}</button>
                            </form>
                        @endauth
                    </div>
                </div>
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
