@extends('layouts.app')
@section('title', 'Venue Favorit – PlayField')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-3xl sm:text-4xl">Venue favorit</h1>
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($venues as $venue)
            <x-venue-card :venue="$venue" />
        @empty
            <p class="col-span-full rounded-2xl border border-dashed border-line p-16 text-center text-ink/60">Belum ada favorit. Tekan ikon hati di halaman venue untuk menyimpannya.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $venues->links() }}</div>
</div>
@endsection
