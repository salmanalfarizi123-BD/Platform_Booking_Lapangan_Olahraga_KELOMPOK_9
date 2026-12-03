@props(['venue'])
@php
    $first = $venue->courts->first()?->sport?->value ?? 'futsal';
    $palettes = [
        'from-emerald-500 to-emerald-800',
        'from-teal-500 to-teal-800',
        'from-sky-500 to-blue-800',
        'from-indigo-500 to-indigo-800',
        'from-lime-600 to-green-800',
        'from-cyan-500 to-cyan-900',
    ];
    $palette = $palettes[$venue->id % count($palettes)];
@endphp
@if ($venue->cover_url)
    <img src="{{ $venue->cover_url }}" alt="{{ $venue->name }}" class="h-full w-full object-cover" loading="lazy">
@else
    <div class="relative h-full w-full overflow-hidden bg-linear-to-br {{ $palette }}">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_25%_15%,rgba(255,255,255,.28),transparent_55%)]"></div>
        <x-court-art :sport="$first" class="absolute inset-0 h-full w-full p-5 text-white/45" />
    </div>
@endif
