@extends('layouts.app')
@section('title', 'Cari Lapangan – PlayField')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-3xl sm:text-4xl">Cari lapangan</h1>
    <p class="mt-2 text-ink/60">{{ $venues->total() }} venue ditemukan</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[18rem_1fr]">
        <form method="GET" action="{{ route('venues.index') }}" class="card h-fit space-y-5 p-5 lg:sticky lg:top-24">
            <div>
                <label for="q" class="label">Nama atau lokasi</label>
                <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Cari venue">
            </div>
            <div>
                <span class="label">Olahraga</span>
                <div class="grid grid-cols-3 gap-1.5 text-center text-sm font-semibold">
                    @foreach (['' => 'Semua', 'futsal' => 'Futsal', 'badminton' => 'Badminton'] as $v => $l)
                        <label class="cursor-pointer rounded-xl border border-line bg-white px-1 py-2 has-[:checked]:border-court has-[:checked]:bg-turf-50 has-[:checked]:text-court">
                            <input type="radio" name="sport" value="{{ $v }}" class="sr-only" @checked(($filters['sport'] ?? '') === $v)>{{ $l }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label for="city" class="label">Kota</label>
                <select id="city" name="city" class="input">
                    <option value="">Semua kota</option>
                    @foreach ($cities as $city)<option @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>@endforeach
                </select>
            </div>
            <div>
                <span class="label">Harga per jam</span>
                <div class="grid grid-cols-2 gap-2">
                    <input name="min_price" type="number" min="0" step="10000" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" class="input" aria-label="Harga minimum">
                    <input name="max_price" type="number" min="0" step="10000" value="{{ $filters['max_price'] ?? '' }}" placeholder="Maks" class="input" aria-label="Harga maksimum">
                </div>
            </div>
            <div>
                <label for="rating" class="label">Rating minimal</label>
                <select id="rating" name="rating" class="input">
                    <option value="">Semua</option>
                    @foreach ([4, 3] as $r)<option value="{{ $r }}" @selected(($filters['rating'] ?? '') == $r)>{{ $r }} bintang ke atas</option>@endforeach
                </select>
            </div>
            <fieldset>
                <legend class="label">Fasilitas</legend>
                <div class="space-y-1.5">
                    @foreach ($facilities as $f)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="facilities[]" value="{{ $f->id }}" class="rounded border-line text-court" @checked(in_array($f->id, $filters['facilities'] ?? []))>
                            {{ $f->name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="sort" class="label">Urutkan</label>
                <select id="sort" name="sort" class="input">
                    @foreach (['popular' => 'Paling sering dipesan', 'rating' => 'Rating tertinggi', 'cheapest' => 'Termurah', 'latest' => 'Terbaru'] as $v => $l)
                        <option value="{{ $v }}" @selected(($filters['sort'] ?? 'popular') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button class="btn btn-signal flex-1">Terapkan</button>
                <a href="{{ route('venues.index') }}" class="btn btn-ghost">Reset</a>
            </div>
        </form>

        <div>
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($venues as $venue)
                    <x-venue-card :venue="$venue" />
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-line p-16 text-center">
                        <p class="font-bold">Tidak ada venue yang cocok.</p>
                        <p class="mt-1 text-sm text-ink/60">Longgarkan filter atau ganti kata kunci.</p>
                    </div>
                @endforelse
            </div>
            <div class="mt-8">{{ $venues->links() }}</div>
        </div>
    </div>
</div>
@endsection
