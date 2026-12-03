@props(['venue'])
@php($sports = collect($venue->sports())->map(fn ($x) => $x instanceof \App\Enums\Sport ? $x : \App\Enums\Sport::tryFrom($x))->filter()->unique())
<article class="grid gap-5 border-t border-line py-6 sm:grid-cols-[13rem_1fr] lg:grid-cols-[15rem_1fr_11rem]">
    <a href="{{ route('venues.show', $venue) }}" class="block aspect-[4/3] overflow-hidden rounded-xl bg-turf-100" tabindex="-1" aria-hidden="true">
        <x-venue-cover :venue="$venue" />
    </a>

    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            @foreach ($sports as $sport)<span class="badge bg-ink text-white">{{ $sport->label() }}</span>@endforeach
            <x-stars :value="$venue->reviews_avg_rating" :count="$venue->reviews_count" />
        </div>
        <h3 class="mt-2 text-xl sm:text-2xl"><a href="{{ route('venues.show', $venue) }}" class="hover:text-court">{{ $venue->name }}</a></h3>
        <p class="mt-1 text-sm text-ink/60">{{ $venue->city }}, buka {{ $venue->open_label }}</p>
        @if ($venue->facilities->isNotEmpty())
            <p class="mt-2 text-sm text-ink/70">{{ $venue->facilities->take(4)->pluck('name')->join(', ') }}</p>
        @endif

        <div class="mt-4">
            <p class="mb-1.5 text-xs font-semibold text-ink/60">Jam kosong berikutnya</p>
            @if (! empty($venue->strip))
                <div class="flex gap-1.5 overflow-x-auto pb-1" role="list">
                    @foreach ($venue->strip as $s)
                        <span role="listitem" title="{{ $s['free'] ? 'Kosong' : 'Terisi' }}"
                              class="grid h-7 min-w-[3.25rem] shrink-0 place-items-center rounded-md text-[11px] font-bold {{ $s['free'] ? 'bg-court text-white' : 'cell-booked' }}">{{ str_replace(':', '.', $s['time']) }}</span>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-ink/50">Sudah tutup hari ini, cek jadwal besok.</p>
            @endif
        </div>
    </div>

    <div class="flex items-end justify-between gap-3 sm:col-span-2 lg:col-span-1 lg:flex-col lg:items-end lg:justify-between">
        @if ($venue->courts_min_price_regular)
        <p class="text-sm text-ink/60 lg:text-right">Mulai dari<span class="block font-display text-lg font-bold text-ink">{{ rupiah($venue->courts_min_price_regular) }}</span>per jam</p>
        @else
        <p class="text-sm text-ink/60 lg:text-right">Belum tersedia<span class="block font-display text-sm font-bold text-ink">booking online</span></p>
        @endif
        <a href="{{ route('venues.show', $venue) }}" class="btn btn-primary">Lihat jadwal</a>
    </div>
</article>
