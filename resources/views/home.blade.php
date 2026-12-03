@extends('layouts.app')

@section('content')
<section class="relative overflow-hidden bg-linear-to-b from-turf-50 via-surface to-chalk">
    <div class="mx-auto max-w-4xl px-4 pb-16 pt-16 text-center sm:px-6 lg:pb-24 lg:pt-24">
        <h1 class="text-4xl sm:text-5xl lg:text-6xl">Booking lapangan futsal dan badminton, tanpa ribet.</h1>
        <p class="mx-auto mt-5 max-w-xl text-lg text-ink/65">Lihat jam kosong secara real-time, bayar online, dan tunjukkan e-ticket saat tiba di lapangan.</p>

        <form action="{{ route('venues.index') }}" method="GET" class="mx-auto mt-10 grid gap-2 rounded-2xl border border-line bg-surface p-2.5 text-left shadow-xl shadow-slate-900/5 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto]">
            <div class="px-3 py-1.5">
                <label for="q" class="block text-xs font-semibold text-ink/55">Venue atau area</label>
                <input id="q" name="q" type="search" placeholder="Cari nama venue" class="mt-0.5 w-full border-0 bg-transparent p-0 text-sm font-medium focus:ring-0 focus:outline-none">
            </div>
            <div class="px-3 py-1.5 sm:border-l sm:border-line">
                <label for="sport" class="block text-xs font-semibold text-ink/55">Olahraga</label>
                <select id="sport" name="sport" class="mt-0.5 w-full border-0 bg-transparent p-0 text-sm font-medium focus:ring-0 focus:outline-none">
                    <option value="">Semua olahraga</option>
                    @foreach ($sports as $sport)<option value="{{ $sport->value }}">{{ $sport->label() }}</option>@endforeach
                </select>
            </div>
            <div class="px-3 py-1.5 lg:border-l lg:border-line">
                <label for="city" class="block text-xs font-semibold text-ink/55">Kota</label>
                <select id="city" name="city" class="mt-0.5 w-full border-0 bg-transparent p-0 text-sm font-medium focus:ring-0 focus:outline-none">
                    <option value="">Semua kota</option>
                    @foreach ($cities as $city)<option>{{ $city }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn-signal px-8 py-3.5">Cari lapangan</button>
        </form>

        <ul class="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm font-medium text-ink/65">
            @foreach (['Jadwal real-time', 'Bayar online aman', 'Refund jelas'] as $point)
                <li class="flex items-center gap-1.5">
                    <svg class="h-4 w-4 text-court" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 011.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>{{ $point }}
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($sports as $sport)
            <a href="{{ route('venues.index', ['sport' => $sport->value]) }}" class="group relative flex h-48
             items-end overflow-hidden rounded-3xl bg-linear-to-br {{ $sport->value === 'futsal' ? 'from-sky-500 to-blue-800' : 'from-emerald-500 to-emerald-800' }} p-7 text-white">
                <img src="{{ asset('images/'.$sport->value.'.png') }}" alt="{{ $sport->label() }}"
                class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                <div class="absolute inset-0 bg-linear-to-t from-black/70 via-black/20 to-transparent"></div>
                <div class="relative flex w-full items-end justify-between gap-4">
                    <div>
                        <h2 class="text-3xl">{{ $sport->label() }}</h2>
                        <p class="mt-1 text-sm text-white/85">{{ $sportCounts[$sport->value] ?? 0 }} venue tersedia</p>
                    </div>
                    <span class="rounded-full bg-white px-4 py-2 text-sm font-bold text-ink">Lihat lapangan</span>
                </div>
            </a>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl sm:text-3xl">Venue populer</h2>
            <p class="mt-1 text-ink/60">Paling sering dipesan pemain minggu ini.</p>
        </div>
        <a href="{{ route('venues.index') }}" class="link hidden text-sm sm:block">Lihat semua</a>
    </div>
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($featured as $venue)
            <x-venue-card :venue="$venue" />
        @empty
            <p class="col-span-full rounded-2xl border border-dashed border-line p-12 text-center text-ink/60">Belum ada venue aktif.</p>
        @endforelse
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
        <h2 class="text-2xl sm:text-3xl">Kenapa pesan lewat PlayField</h2>
    </div>
    <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Jadwal real-time', 'Jam yang sudah terisi langsung terlihat. Tidak ada lagi tabrakan jadwal.', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5'],
            ['Pembayaran aman', 'Transfer, QRIS, dan e-wallet lewat Midtrans. Bisa bayar DP '.config('booking.dp_percent').'% dulu.', 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z'],
            ['E-ticket QR', 'Setelah bayar, tiket langsung ada di ponsel. Cukup tunjukkan ke petugas.', 'M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5zM13.5 13.5h.75v.75h-.75zM19.5 13.5h.75v.75h-.75zM13.5 19.5h.75v.75h-.75zM19.5 19.5h.75v.75h-.75zM16.5 16.5h.75v.75h-.75z'],
            ['Refund jelas', 'Batal 24 jam sebelum main dapat refund penuh. Jadwal juga bisa dipindah.', 'M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3'],
        ] as [$title, $text, $icon])
            <div class="card p-6">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-turf-50 text-court">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                </span>
                <h3 class="mt-4 text-lg">{{ $title }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink/65">{{ $text }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
    <h2 class="text-2xl sm:text-3xl">Cara memesan</h2>
    <ol class="mt-8 grid gap-6 md:grid-cols-3">
        @foreach ([
            ['Pilih lapangan dan jam', 'Cari venue, pilih lapangan, tanggal, lalu jam yang masih kosong.'],
            ['Bayar online', 'Slot ditahan '.config('booking.hold_minutes').' menit untuk Anda selama proses pembayaran.'],
            ['Main', 'Tunjukkan e-ticket di venue dan langsung mulai bermain.'],
        ] as $i => [$title, $text])
            <li class="flex gap-4">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-sm font-bold text-white">{{ $i + 1 }}</span>
                <div>
                    <h3 class="text-lg">{{ $title }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-ink/65">{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>

<section class="mx-auto mt-24 max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-emerald-600 to-emerald-800 p-8 text-white sm:p-12">
        <x-court-art sport="futsal" class="pointer-events-none absolute -right-10 top-1/2 hidden h-72 w-[30rem] -translate-y-1/2 text-white/15 lg:block" />
        <div class="relative max-w-xl">
            <h2 class="text-2xl sm:text-3xl">Punya lapangan? Isi jam kosongnya.</h2>
            <p class="mt-3 text-white/85">Atur tarif per jam, terima pembayaran online, dan pantau pendapatan dari satu dashboard.</p>
            <a href="{{ route('register') }}" class="btn mt-6 bg-white px-6 py-3 text-ink hover:bg-slate-100">Daftarkan venue</a>
        </div>
    </div>
</section>
@endsection
