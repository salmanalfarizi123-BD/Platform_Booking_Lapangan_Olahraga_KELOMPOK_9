@extends('layouts.app')
@section('title', 'Pembayaran – PlayField')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-10 sm:px-6"
     x-data="{ left: Math.max(0, Math.floor(({{ $booking->expires_at->timestamp }} * 1000 - Date.now()) / 1000)),
               get label() { const m = Math.floor(this.left / 60), s = this.left % 60; return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0'); } }"
     x-init="setInterval(() => { if (left > 0) { left--; if (left === 0) location.reload(); } }, 1000)">
    <h1 class="text-3xl font-extrabold">Selesaikan pembayaran</h1>

    <div class="mt-6 flex items-center justify-between rounded-xl bg-turf-900 p-5 text-white">
        <div>
            <p class="text-sm text-turf-200">Slot Anda ditahan selama</p>
            <p class="font-display text-4xl font-extrabold tabular-nums" x-text="label"></p>
        </div>
        <x-court-art sport="futsal" class="hidden h-16 w-28 text-white/30 sm:block" />
    </div>

    <section class="card mt-6 p-6">
        <p class="text-sm text-slate-500">{{ $booking->code }}</p>
        <h2 class="text-xl font-bold">{{ $booking->venue->name }} · {{ $booking->court->name }}</h2>
        <p class="text-slate-600">{{ $booking->starts_at->translatedFormat('l, d F Y') }}, {{ $booking->starts_at->format('H.i') }}–{{ $booking->ends_at->format('H.i') }} ({{ $booking->hours }} jam)</p>
        <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
            <div class="flex justify-between"><dt class="text-slate-600">Total booking</dt><dd>{{ rupiah($booking->total) }}</dd></div>
            @if ($booking->payment_option === 'dp')
                <div class="flex justify-between"><dt class="text-slate-600">Sisa dibayar di venue</dt><dd>{{ rupiah($booking->total - $payment->gross_amount) }}</dd></div>
            @endif
            <div class="flex justify-between text-lg font-bold"><dt>Bayar sekarang</dt><dd>{{ rupiah($payment->gross_amount) }}</dd></div>
        </dl>
    </section>

    @if ($driver === 'fake')
        <section class="card mt-6 border-amber-300 bg-amber-50 p-6">
            <h2 class="font-bold text-amber-900">Mode simulasi pembayaran</h2>
            <p class="mt-1 text-sm text-amber-900/80">Gateway belum dikonfigurasi (PAYMENT_DRIVER=fake). Tombol di bawah mensimulasikan hasil pembayaran untuk demo. Untuk Midtrans sungguhan, lihat README.</p>
            <div class="mt-4 flex gap-3">
                <form method="POST" action="{{ route('bookings.simulate', $booking) }}">@csrf<input type="hidden" name="result" value="success"><button class="btn btn-primary">Simulasikan berhasil</button></form>
                <form method="POST" action="{{ route('bookings.simulate', $booking) }}">@csrf<input type="hidden" name="result" value="fail"><button class="btn btn-ghost">Simulasikan gagal</button></form>
            </div>
        </section>
    @else
        <button id="pay-button" type="button" class="btn btn-signal mt-6 w-full py-3.5 text-base">Pilih metode pembayaran</button>
        <p class="hint text-center">Transfer bank, QRIS, e-wallet, dan kartu melalui Midtrans.</p>
    @endif

    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="mt-6 text-center" onsubmit="return confirm('Batalkan booking ini?')">
        @csrf <button class="text-sm text-slate-500 underline hover:text-red-600">Batalkan booking</button>
    </form>
</div>
@endsection

@if ($driver === 'midtrans')
    @push('scripts')
        <script src="{{ config('booking.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('booking.midtrans.client_key') }}"></script>
        <script>
            const finish = @js(route('payments.finish', ['order_id' => $payment->order_id]));
            document.getElementById('pay-button').addEventListener('click', () => {
                window.snap.pay(@js($payment->snap_token), {
                    onSuccess: () => location.href = finish,
                    onPending: () => location.href = finish,
                    onError: () => alert('Pembayaran gagal. Silakan coba lagi.'),
                });
            });
        </script>
    @endpush
@endif
