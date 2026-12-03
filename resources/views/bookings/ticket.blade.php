@extends('layouts.app')
@section('title', 'E-Ticket '.$booking->code)

@section('content')
<div class="mx-auto max-w-md px-4 py-10">
    <div class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-line">
        <div class="relative bg-turf-900 p-6 text-white">
            <x-court-art :sport="$booking->court->sport->value" class="absolute inset-0 h-full w-full p-2 text-white/10" />
            <p class="relative text-xs text-turf-200">E-ticket</p>
            <h1 class="relative mt-1 text-2xl font-extrabold">{{ $booking->venue->name }}</h1>
            <p class="relative text-turf-100">{{ $booking->court->name }}</p>
        </div>
        <div class="p-6">
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div><dt class="text-slate-500">Tanggal</dt><dd class="font-semibold">{{ $booking->starts_at->translatedFormat('d F Y') }}</dd></div>
                <div><dt class="text-slate-500">Jam</dt><dd class="font-semibold">{{ $booking->starts_at->format('H.i') }}–{{ $booking->ends_at->format('H.i') }}</dd></div>
                <div><dt class="text-slate-500">Nama</dt><dd class="font-semibold">{{ $booking->customer_label }}</dd></div>
                <div><dt class="text-slate-500">Status</dt><dd class="font-semibold">{{ $booking->status->label() }}</dd></div>
            </dl>
            @if ($booking->balance_due > 0)
                <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Sisa pembayaran {{ rupiah($booking->balance_due) }} dibayar di venue.</p>
            @endif
        </div>
        <div class="border-t-2 border-dashed border-line p-6 text-center">
            <div id="qr" class="mx-auto inline-block rounded-lg bg-white p-2"></div>
            <p class="mt-3 font-display text-2xl font-extrabold tracking-widest">{{ $booking->code }}</p>
            <p class="text-xs text-slate-500">Tunjukkan kode ini ke petugas saat tiba.</p>
        </div>
    </div>
    <div class="mt-6 flex justify-center gap-3 print:hidden">
        <button onclick="window.print()" class="btn btn-primary">Cetak</button>
        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-ghost">Kembali</a>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>new QRCode(document.getElementById('qr'), { text: @js($booking->code), width: 180, height: 180, correctLevel: QRCode.CorrectLevel.M });</script>
@endpush
