<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>@yield('title', 'PlayField – Booking Lapangan Futsal & Badminton')</title>
    <meta name="description" content="@yield('description', 'Lihat jam kosong lapangan futsal dan badminton, pesan, bayar online, langsung main.')">
    @stack('head')
</head>
<body class="flex min-h-screen flex-col">
@php($user = auth()->user())
<header class="sticky top-0 z-40 border-b border-line bg-white/85 backdrop-blur-lg" x-data="{ open: false, menu: false }">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="PlayField, beranda">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-court"><x-logo class="h-5 w-5 text-white" /></span>
            <span class="text-lg font-extrabold tracking-tight text-ink">PlayField</span>
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Utama">
            <a href="{{ route('venues.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold hover:bg-slate-100 {{ request()->routeIs('venues.*') ? 'text-court' : 'text-ink/70' }}">Cari lapangan</a>
            @auth
                @if ($user->isCustomer())
                    <a href="{{ route('bookings.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold hover:bg-slate-100 {{ request()->routeIs('bookings.*') ? 'text-court' : 'text-ink/70' }}">Booking saya</a>
                    <a href="{{ route('favorites.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold hover:bg-slate-100 {{ request()->routeIs('favorites.*') ? 'text-court' : 'text-ink/70' }}">Favorit</a>
                @else
                    <a href="{{ $user->dashboardRoute() }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-ink/70 hover:bg-slate-100">Dashboard</a>
                @endif
            @endauth
        </nav>

        <div class="flex items-center gap-2">
            <button type="button"
                x-data="{ dark: document.documentElement.classList.contains('dark') }"
                x-on:click="dark = !dark; document.documentElement.classList.toggle('dark', dark); try { localStorage.setItem('theme', dark ? 'dark' : 'light') } catch (e) {}"
                class="rounded-lg p-2 text-ink/70 hover:bg-slate-100" aria-label="Ganti tema terang/gelap">
                <svg x-show="!dark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                <svg x-cloak x-show="dark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M12 3v2m0 14v2M5 12H3m18 0h-2m-2.6-6.4l-1.4 1.4M7 17l-1.4 1.4m0-12.8L7 7m10 10l1.4 1.4M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </button>
            @auth
                @php($unread = $user->unreadNotifications()->count())
                <a href="{{ route('notifications.index') }}" class="relative rounded-lg p-2 text-ink/70 hover:bg-slate-100" aria-label="Notifikasi">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                    @if ($unread)<span class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-signal px-1 text-[10px] font-bold text-white">{{ $unread }}</span>@endif
                </a>
                <div class="relative">
                    <button type="button" x-on:click="menu = !menu" x-on:click.outside="menu = false" class="flex items-center gap-2 rounded-xl border border-line bg-white px-2.5 py-1.5 text-sm font-semibold hover:bg-slate-50">
                        @if ($user->avatar)<img src="{{ $user->avatar }}" alt="" class="h-6 w-6 rounded-full object-cover" referrerpolicy="no-referrer">@else<span class="grid h-6 w-6 place-items-center rounded-full bg-ink text-xs font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>@endif
                        <span class="hidden max-w-28 truncate sm:block">{{ $user->name }}</span>
                    </button>
                    <div x-cloak x-show="menu" x-transition.origin.top.right class="absolute right-0 mt-2 w-52 rounded-xl border border-line bg-white p-1.5">
                        <p class="px-3 py-2 text-xs text-slate-500">{{ $user->role->label() }}</p>
                        @if (! $user->isCustomer())<a href="{{ $user->dashboardRoute() }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-chalk">Dashboard</a>@endif
                        <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-chalk">Profil</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Keluar</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-signal hidden sm:inline-flex">Daftar</a>
            @endauth
            <button type="button" x-on:click="open = !open" class="rounded-lg p-2 hover:bg-slate-100 md:hidden" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <nav x-cloak x-show="open" class="border-t border-line bg-white px-4 py-3 md:hidden">
        <a href="{{ route('venues.index') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold">Cari lapangan</a>
        @auth
            @if ($user->isCustomer())
                <a href="{{ route('bookings.index') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold">Booking saya</a>
                <a href="{{ route('favorites.index') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold">Favorit</a>
            @endif
        @else
            <a href="{{ route('register') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold">Daftar</a>
        @endauth
    </nav>
</header>

@include('partials.flash')

<main class="flex-1">@yield('content')</main>

<footer class="mt-24 bg-ink text-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <p class="flex items-center gap-2.5 text-2xl font-extrabold tracking-tight"><x-logo class="h-7 w-7 text-white" />PlayField</p>
        <div class="mt-10 grid gap-10 text-sm md:grid-cols-3">
            <p class="max-w-xs text-white/70">Pesan lapangan futsal dan badminton tanpa tanya-tanya admin. Jadwal selalu terbarui, pembayaran online, tiket langsung di ponsel.</p>
            <div>
                <p class="font-semibold">Jelajahi</p>
                <ul class="mt-3 space-y-2 text-white/70">
                    <li><a class="block py-1.5 hover:text-white" href="{{ route('venues.index', ['sport' => 'futsal']) }}">Lapangan futsal</a></li>
                    <li><a class="block py-1.5 hover:text-white" href="{{ route('venues.index', ['sport' => 'badminton']) }}">Lapangan badminton</a></li>
                    <li><a class="block py-1.5 hover:text-white" href="{{ route('register') }}">Daftarkan venue Anda</a></li>
                </ul>
            </div>
            <div>
                <p class="font-semibold">Kebijakan pembatalan</p>
                <ul class="mt-3 space-y-2 text-white/70">
                    <li>Batal 24 jam sebelum main atau lebih awal: refund penuh</li>
                    <li>Batal 6 sampai 24 jam sebelum main: refund 50%</li>
                    <li>Batal kurang dari 6 jam: tanpa refund</li>
                </ul>
            </div>
        </div>
        <p class="mt-12 border-t border-white/10 pt-6 text-xs text-white/50">© {{ date('Y') }} PlayField</p>
    </div>
</footer>
@stack('scripts')
</body>
</html>