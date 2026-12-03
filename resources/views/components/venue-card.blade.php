@props(['venue'])
@php
    $sports = collect($venue->sports())->map(fn ($x) => $x instanceof \App\Enums\Sport ? $x : \App\Enums\Sport::tryFrom($x))->filter()->unique();
    $free = collect($venue->strip ?? [])->where('free', true)->count();
@endphp
<a href="{{ route('venues.show', $venue) }}" class="group card flex flex-col overflow-hidden transition hover:shadow-lg hover:shadow-slate-900/10">
    <div class="relative aspect-[16/10] overflow-hidden">
        <x-venue-cover :venue="$venue" />
        <div class="absolute left-3 top-3 flex gap-1.5">
            @foreach ($sports as $sport)<span class="badge bg-white/95 text-ink backdrop-blur">{{ $sport->label() }}</span>@endforeach
        </div>
        @if ($free)
            <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-bold text-ink shadow-sm">
                <i class="h-2 w-2 rounded-full bg-emerald-500"></i>{{ $free }} jam kosong hari ini
            </span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-start justify-between gap-3">
            <h3 class="text-lg leading-snug group-hover:text-court">{{ $venue->name }}</h3>
            <x-stars :value="$venue->reviews_avg_rating" :count="$venue->reviews_count" class="shrink-0" />
        </div>
        <p class="mt-1 text-sm text-ink/60">{{ $venue->city }}@unless ($venue->source), buka {{ $venue->open_label }}@endunless</p>
        @if ($venue->facilities->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($venue->facilities->take(3) as $f)<span class="rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-ink/70">{{ $f->name }}</span>@endforeach
            </div>
        @endif
        @if ($venue->courts_min_price_regular)
            <p class="mt-auto pt-5 text-sm text-ink/60">Mulai <span class="text-lg font-extrabold text-ink">{{ rupiah($venue->courts_min_price_regular) }}</span> / jam</p>
        @else
            <p class="mt-auto pt-5 text-sm text-ink/60">Belum tersedia booking online</p>
        @endif
    </div>
</a>
