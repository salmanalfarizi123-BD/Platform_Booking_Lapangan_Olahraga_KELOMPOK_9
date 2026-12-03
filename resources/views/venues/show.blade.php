@extends('layouts.app')
@section('title', $venue->name.' – PlayField')
@section('description', \Illuminate\Support\Str::limit(strip_tags($venue->description ?? 'Booking lapangan di '.$venue->name), 150))

@section('content')
@php
    $images = collect([$venue->cover_url])->merge($venue->photos->map(fn ($p) => $p->url))->filter()->values();
    $firstSport = $venue->courts->first()?->sport->value ?? 'futsal';
    $maxDate = today()->addDays(config('booking.max_advance_days'))->format('Y-m-d');
@endphp
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    @if ($venue->status->value !== 'approved')
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Venue ini berstatus <strong>{{ $venue->status->label() }}</strong> dan hanya terlihat oleh Anda. @if($venue->rejection_note) Catatan: {{ $venue->rejection_note }} @endif</div>
    @endif

    <div class="mx-auto grid aspect-video max-w-4xl gap-2 overflow-hidden rounded-3xl sm:grid-cols-4 sm:grid-rows-2">
        @if ($images->isEmpty())
            <div class="col-span-full row-span-2 bg-turf-800"><x-court-art :sport="$firstSport" class="h-full w-full p-6 text-white/50" /></div>
        @else
            <img src="{{ $images[0] }}" alt="{{ $venue->name }}" class="h-full w-full object-cover {{ $images->count() > 1 ? 'sm:col-span-2 sm:row-span-2' : 'col-span-full row-span-2' }}">
            @foreach ($images->slice(1, 4) as $img)
                <img src="{{ $img }}" alt="Foto {{ $venue->name }}" class="hidden h-full w-full object-cover sm:block" loading="lazy">
            @endforeach
        @endif
    </div>

    <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_24rem]">
        <div class="min-w-0">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-3xl sm:text-4xl">{{ $venue->name }}</h1>
                    <p class="mt-2 text-slate-600">{{ $venue->address }}, {{ $venue->city }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                        <x-stars :value="$venue->reviews_avg_rating" :count="$venue->reviews_count" />
                        <span class="text-slate-300">|</span>
                        <span>Buka {{ $venue->open_label }}</span>
                        @if ($venue->phone)<span class="text-slate-300">|</span><span>{{ $venue->phone }}</span>@endif
                    </div>
                </div>
                @auth
                    <form method="POST" action="{{ route('favorites.toggle', $venue) }}">@csrf
                        <button class="rounded-full border border-line bg-white p-2.5 hover:bg-turf-50" aria-label="{{ $isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit' }}">
                            <svg class="h-5 w-5 {{ $isFavorite ? 'fill-signal text-signal' : 'text-slate-500' }}" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                        </button>
                    </form>
                @endauth
            </div>

            @if ($venue->description)
                <p class="mt-6 max-w-3xl whitespace-pre-line leading-relaxed text-slate-700">{{ $venue->description }}</p>
            @endif

            @if ($venue->facilities->isNotEmpty())
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($venue->facilities as $f)<span class="rounded-lg bg-turf-100 px-3 py-1 text-sm font-medium text-turf-800">{{ $f->name }}</span>@endforeach
                </div>
            @endif

            <h2 class="mt-12 text-2xl font-bold">Lapangan & tarif</h2>
            <div class="card mt-4 overflow-x-auto">
                <table class="w-full min-w-[34rem]">
                    <thead class="border-b border-line bg-turf-50"><tr><th class="th">Lapangan</th><th class="th">Lantai</th><th class="th">Reguler</th><th class="th">Weekend</th><th class="th">Jam ramai</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($venue->courts as $c)
                            <tr>
                                <td class="td"><span class="font-semibold">{{ $c->name }}</span><span class="ml-2 badge bg-turf-100 text-turf-800">{{ $c->sport->label() }}</span></td>
                                <td class="td text-slate-600">{{ $c->surface ?? '–' }}</td>
                                <td class="td">{{ rupiah($c->price_regular) }}</td>
                                <td class="td">{{ $c->price_weekend ? rupiah($c->price_weekend) : '–' }}</td>
                                <td class="td">@if ($c->price_prime){{ rupiah($c->price_prime) }}<span class="block text-xs text-slate-500">{{ substr($c->prime_start, 0, 5) }}–{{ substr($c->prime_end, 0, 5) }}</span>@else – @endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="hint">Harga per jam. Tarif weekend berlaku Sabtu–Minggu; tarif jam ramai berlaku pada rentang jam yang tertera.</p>

            @if ($venue->latitude && $venue->longitude)
                @php($lat = (float) $venue->latitude)
                @php($lng = (float) $venue->longitude)
                <h2 class="mt-12 text-2xl font-bold">Lokasi</h2>
                <div class="card mt-4 overflow-hidden">
                    <iframe title="Peta {{ $venue->name }}" class="h-72 w-full" loading="lazy"
                        src="https://www.openstreetmap.org/export/embed.html?bbox={{ $lng - 0.004 }},{{ $lat - 0.003 }},{{ $lng + 0.004 }},{{ $lat + 0.003 }}&layer=mapnik&marker={{ $lat }},{{ $lng }}"></iframe>
                </div>
                <a class="link mt-2 inline-block text-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $lat }},{{ $lng }}">Buka rute di Google Maps</a>
            @endif

            <h2 class="mt-12 text-2xl font-bold">Ulasan pemain</h2>
            <div class="mt-4 space-y-4">
                @forelse ($reviews as $r)
                    <article class="card p-5">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold">{{ $r->user->name }}</p>
                            <p class="text-xs text-slate-500">{{ $r->created_at->diffForHumans() }}</p>
                        </div>
                        <p class="mt-1 text-sun" aria-label="Rating {{ $r->rating }} dari 5">{{ str_repeat('★', $r->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $r->rating) }}</span></p>
                        @if ($r->comment)<p class="mt-2 text-sm text-slate-700">{{ $r->comment }}</p>@endif
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-line p-8 text-center text-sm text-slate-500">Belum ada ulasan. Jadilah yang pertama setelah bermain di sini.</p>
                @endforelse
            </div>
        </div>

        {{-- Widget booking --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            @if ($venue->courts->isEmpty())
                <div class="card p-6 text-sm text-slate-600">
                    @if ($venue->source)
                        <p class="font-semibold text-ink">Booking online belum tersedia</p>
                        <p class="mt-1">Venue ini terdaftar di direktori PlayField, tapi pemiliknya belum bergabung. Hubungi langsung{{ $venue->phone ? ': '.$venue->phone : ' lewat lokasi di peta' }}.</p>
                        @if ($venue->latitude)<a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $venue->latitude }},{{ $venue->longitude }}" class="btn btn-ghost mt-4">Buka di Google Maps</a>@endif
                    @else
                        Venue ini belum memiliki lapangan aktif.
                    @endif
                </div>
            @else
            <form method="POST" action="{{ route('bookings.store') }}" class="panel-ink p-5"
                  x-data="slotPicker({
                      courts: @js($courtsJson),
                      courtId: {{ (int) old('court_id', $pref['court'] ?? $courtsJson[0]['id']) }},
                      date: @js(old('date', $pref['date'])),
                      preselect: @js($pref['start']),
                      minDate: @js(today()->format('Y-m-d')),
                      maxDate: @js($maxDate),
                      maxHours: {{ config('booking.max_hours') }},
                      dpPercent: {{ config('booking.dp_percent') }},
                      slotsUrl: @js(route('courts.slots', '__ID__')),
                      voucherUrl: @js(route('vouchers.check')),
                  })">
                @csrf
                <h2 class="text-xl font-bold">Pilih jadwal</h2>

                <div class="mt-4 space-y-4">
                    @if ($venue->courts->count() > 1)
                        <div>
                            <label for="court_id" class="label">Lapangan</label>
                            <select id="court_id" name="court_id" class="input" x-model.number="courtId">
                                <template x-for="c in courts" :key="c.id"><option :value="c.id" x-text="c.name + ' · ' + c.sport"></option></template>
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="court_id" x-model="courtId">
                    @endif
                    <div>
                        <label for="date" class="label">Tanggal</label>
                        <input id="date" name="date" type="date" class="input" x-model="date" :min="minDate" :max="maxDate" required>
                    </div>
                </div>

                @include('partials.slot-grid')

                <template x-for="t in selected" :key="t"><input type="hidden" name="hours[]" :value="t"></template>

                <div x-cloak x-show="selected.length" class="mt-5 space-y-4 border-t border-line pt-5">
                    <fieldset>
                        <legend class="label">Pembayaran</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer rounded-lg border border-line p-2.5 text-center text-sm has-[:checked]:border-turf-600 has-[:checked]:bg-turf-50">
                                <input type="radio" name="payment_option" value="full" x-model="option" class="sr-only">Bayar lunas
                            </label>
                            <label class="cursor-pointer rounded-lg border border-line p-2.5 text-center text-sm has-[:checked]:border-turf-600 has-[:checked]:bg-turf-50">
                                <input type="radio" name="payment_option" value="dp" x-model="option" class="sr-only">DP {{ config('booking.dp_percent') }}%
                            </label>
                        </div>
                    </fieldset>
                    <div>
                        <label for="voucher" class="label">Kode voucher</label>
                        <div class="flex gap-2">
                            <input id="voucher" name="voucher" x-model="voucher" class="input uppercase" placeholder="Opsional" maxlength="40">
                            <button type="button" class="btn btn-ghost" x-on:click="checkVoucher()" x-bind:disabled="checking">Pakai</button>
                        </div>
                        <p class="mt-1 text-xs" x-show="voucherMsg" x-text="voucherMsg" x-bind:class="voucherOk ? 'text-turf-700' : 'text-red-600'"></p>
                    </div>

                    <dl class="space-y-1.5 rounded-lg bg-chalk p-4 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-600">Jam main</dt><dd class="font-semibold" x-text="range"></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-600">Subtotal</dt><dd x-text="fmt(subtotal)"></dd></div>
                        <div class="flex justify-between text-turf-700" x-show="discount"><dt>Diskon</dt><dd x-text="'- ' + fmt(discount)"></dd></div>
                        <div class="flex justify-between border-t border-turf-200 pt-2 text-base font-bold"><dt>Total</dt><dd x-text="fmt(total)"></dd></div>
                        <div class="flex justify-between text-slate-600" x-show="option === 'dp'"><dt>Bayar sekarang</dt><dd class="font-semibold" x-text="fmt(dueNow)"></dd></div>
                    </dl>
                </div>

                @auth
                    <button class="btn btn-signal mt-5 w-full py-3" x-bind:disabled="!selected.length">Lanjut ke pembayaran</button>
                @else
                    <a href="{{ route('login') }}" class="btn btn-signal mt-5 w-full py-3">Masuk untuk booking</a>
                @endauth
                <p class="hint text-center">Slot ditahan {{ config('booking.hold_minutes') }} menit setelah Anda melanjutkan.</p>
            </form>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.slot-picker-script')
@endpush
