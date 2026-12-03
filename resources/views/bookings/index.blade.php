@extends('layouts.app')
@section('title', 'Booking Saya – PlayField')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-extrabold">Booking saya</h1>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('bookings.index') }}" class="btn btn-sm {{ ! $status ? 'btn-primary' : 'btn-ghost' }}">Semua</a>
        @foreach (\App\Enums\BookingStatus::cases() as $s)
            <a href="{{ route('bookings.index', ['status' => $s->value]) }}" class="btn btn-sm {{ $status === $s->value ? 'btn-primary' : 'btn-ghost' }}">{{ $s->label() }}</a>
        @endforeach
    </div>

    <div class="mt-6 space-y-4">
        @forelse ($bookings as $b)
            <article class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge {{ $b->status->badge() }}">{{ $b->status->label() }}</span>
                        <span class="text-xs text-slate-500">{{ $b->code }}</span>
                    </div>
                    <h2 class="mt-2 truncate text-lg font-bold">{{ $b->venue->name }} · {{ $b->court->name }}</h2>
                    <p class="text-sm text-slate-600">{{ $b->starts_at->translatedFormat('l, d F Y') }}, {{ $b->starts_at->format('H.i') }}–{{ $b->ends_at->format('H.i') }}</p>
                </div>
                <div class="flex items-center gap-3 sm:flex-col sm:items-end">
                    <p class="font-bold">{{ rupiah($b->total) }}</p>
                    <div class="flex gap-2">
                        @if ($b->status === \App\Enums\BookingStatus::PendingPayment)
                            <a href="{{ route('bookings.pay', $b) }}" class="btn btn-signal btn-sm">Bayar</a>
                        @endif
                        @if ($b->canBeReviewed())
                            <a href="{{ route('bookings.show', $b) }}#ulasan" class="btn btn-ghost btn-sm">Beri ulasan</a>
                        @endif
                        <a href="{{ route('bookings.show', $b) }}" class="btn btn-ghost btn-sm">Detail</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-line p-12 text-center">
                <p class="font-semibold">Belum ada booking.</p>
                <a href="{{ route('venues.index') }}" class="btn btn-primary mt-4">Cari lapangan</a>
            </div>
        @endforelse
    </div>
    <div class="mt-8">{{ $bookings->links() }}</div>
</div>
@endsection
