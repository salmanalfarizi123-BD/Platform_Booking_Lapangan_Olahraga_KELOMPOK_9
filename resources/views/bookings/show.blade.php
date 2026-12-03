@extends('layouts.app')
@section('title', 'Booking '.$booking->code.' – PlayField')

@section('content')
@php
    $isCustomer = auth()->id() === $booking->user_id;
    $paidStates = [\App\Enums\BookingStatus::Paid, \App\Enums\BookingStatus::CheckedIn, \App\Enums\BookingStatus::Completed];
@endphp
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <a href="{{ $isCustomer ? route('bookings.index') : url()->previous() }}" class="link text-sm">Kembali</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span>
            <h1 class="mt-2 text-3xl font-extrabold">{{ $booking->venue->name }}</h1>
            <p class="text-slate-600">{{ $booking->court->name }} · Kode <strong>{{ $booking->code }}</strong></p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (in_array($booking->status, $paidStates, true))
                <a href="{{ route('bookings.ticket', $booking) }}" class="btn btn-primary">E-ticket</a>
                <a href="{{ route('bookings.invoice', $booking) }}" class="btn btn-ghost">Invoice PDF</a>
            @endif
            @if ($isCustomer && $booking->status === \App\Enums\BookingStatus::PendingPayment)
                <a href="{{ route('bookings.pay', $booking) }}" class="btn btn-signal">Bayar sekarang</a>
            @endif
        </div>
    </div>

    <div class="mt-8 grid gap-6 md:grid-cols-[1fr_20rem]">
        <section class="card p-6">
            <h2 class="text-xl font-bold">Jadwal</h2>
            <p class="mt-2 text-lg font-semibold">{{ $booking->starts_at->translatedFormat('l, d F Y') }}</p>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($booking->items->sortBy('slot_start') as $item)
                    <li class="flex justify-between py-2"><span>{{ $item->slot_start->format('H.i') }} – {{ $item->slot_end->format('H.i') }}</span><span>{{ rupiah($item->price) }}</span></li>
                @endforeach
            </ul>
            <p class="mt-4 text-sm text-slate-600">{{ $booking->venue->address }}, {{ $booking->venue->city }}</p>
            @if ($booking->rescheduled_count)<p class="mt-2 text-xs text-slate-500">Jadwal sudah pernah diubah.</p>@endif
            @if ($booking->status === \App\Enums\BookingStatus::PendingPayment && $booking->expires_at)
                <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Bayar sebelum {{ $booking->expires_at->format('H.i') }} atau slot akan dilepas.</p>
            @endif
            @if ($booking->cancel_reason && in_array($booking->status, [\App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::Expired], true))
                <p class="mt-4 text-sm text-slate-600">Alasan: {{ $booking->cancel_reason }}</p>
            @endif
        </section>

        <section class="card h-fit p-6">
            <h2 class="text-xl font-bold">Pembayaran</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-600">Subtotal</dt><dd>{{ rupiah($booking->subtotal) }}</dd></div>
                @if ($booking->discount)<div class="flex justify-between text-turf-700"><dt>Diskon {{ $booking->voucher?->code }}</dt><dd>- {{ rupiah($booking->discount) }}</dd></div>@endif
                <div class="flex justify-between border-t border-line pt-2 font-bold"><dt>Total</dt><dd>{{ rupiah($booking->total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-600">Sudah dibayar</dt><dd>{{ rupiah($booking->paid_amount) }}</dd></div>
                @if (in_array($booking->status, [\App\Enums\BookingStatus::Paid, \App\Enums\BookingStatus::CheckedIn], true) && $booking->balance_due > 0)
                    <div class="flex justify-between font-semibold text-signal-dark"><dt>Sisa (bayar di venue)</dt><dd>{{ rupiah($booking->balance_due) }}</dd></div>
                @endif
                @if ($booking->payment_method)<div class="flex justify-between"><dt class="text-slate-600">Metode</dt><dd class="capitalize">{{ str_replace('_', ' ', $booking->payment_method) }}</dd></div>@endif
            </dl>
            @foreach ($booking->refunds as $refund)
                <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">Refund {{ rupiah($refund->amount) }}: {{ $refund->status === 'processed' ? 'sudah diproses' : 'menunggu diproses admin' }}.</p>
            @endforeach
        </section>
    </div>

    @if ($isCustomer && ($booking->canBeRescheduled() || $booking->canBeCancelled()))
        <section class="card mt-6 p-6">
            <h2 class="text-xl font-bold">Ubah atau batalkan</h2>
            <div class="mt-4 flex flex-wrap items-start gap-3">
                @if ($booking->canBeRescheduled())
                    <a href="{{ route('bookings.reschedule', $booking) }}" class="btn btn-ghost">Jadwalkan ulang</a>
                @endif
                @if ($booking->canBeCancelled())
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="flex flex-1 flex-col gap-2 sm:flex-row" onsubmit="return confirm('Yakin membatalkan booking ini?')">
                        @csrf
                        <input name="reason" class="input" placeholder="Alasan pembatalan (opsional)" maxlength="200">
                        <button class="btn btn-danger shrink-0">Batalkan</button>
                    </form>
                @endif
            </div>
            @if ($booking->status === \App\Enums\BookingStatus::Paid)
                @php($pct = $booking->refundPercent())
                <p class="mt-3 text-sm text-slate-600">Jika dibatalkan sekarang, refund {{ $pct }}% ({{ rupiah(intdiv($booking->paid_amount * $pct, 100)) }}). Kebijakan: ≥24 jam 100%, ≥6 jam 50%, lebih dekat dari itu tidak ada refund.</p>
            @endif
        </section>
    @elseif (! $isCustomer && auth()->user()->isOwner())
        <a href="{{ url('/mitra') }}" class="btn btn-primary mt-6">Kelola di panel mitra</a>
    @endif

    @if ($isCustomer)
        <section id="ulasan" class="mt-6">
            @if ($booking->review)
                <div class="card p-6">
                    <h2 class="text-xl font-bold">Ulasan Anda</h2>
                    <p class="mt-1 text-sun">{{ str_repeat('★', $booking->review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $booking->review->rating) }}</span></p>
                    <p class="mt-2 text-sm">{{ $booking->review->comment }}</p>
                </div>
            @elseif ($booking->canBeReviewed())
                <form method="POST" action="{{ route('reviews.store', $booking) }}" class="card p-6" x-data="{ rating: 5 }">
                    @csrf
                    <h2 class="text-xl font-bold">Bagaimana pengalaman Anda?</h2>
                    <input type="hidden" name="rating" :value="rating">
                    <div class="mt-3 flex gap-1" role="radiogroup" aria-label="Rating">
                        @foreach (range(1, 5) as $i)
                            <button type="button" x-on:click="rating = {{ $i }}" class="text-3xl leading-none" :class="rating >= {{ $i }} ? 'text-sun' : 'text-slate-300'" aria-label="{{ $i }} bintang">★</button>
                        @endforeach
                    </div>
                    <textarea name="comment" rows="3" maxlength="1000" class="input mt-4" placeholder="Ceritakan kondisi lapangan, pelayanan, dan fasilitas"></textarea>
                    <button class="btn btn-primary mt-4">Kirim ulasan</button>
                </form>
            @endif
        </section>
    @endif
</div>
@endsection
