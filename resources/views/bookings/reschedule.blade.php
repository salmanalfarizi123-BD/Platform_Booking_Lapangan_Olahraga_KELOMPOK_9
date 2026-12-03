@extends('layouts.app')
@section('title', 'Jadwalkan Ulang – PlayField')

@section('content')
<div class="mx-auto max-w-lg px-4 py-10">
    <a href="{{ route('bookings.show', $booking) }}" class="link text-sm">Kembali</a>
    <h1 class="mt-3 text-3xl font-extrabold">Jadwalkan ulang</h1>
    <p class="mt-2 text-sm text-slate-600">{{ $booking->venue->name }} · {{ $booking->court->name }}. Durasi tetap {{ $booking->hours }} jam, tanpa perubahan harga. Hanya bisa dilakukan sekali.</p>

    <form method="POST" action="{{ route('bookings.reschedule.store', $booking) }}" class="card mt-6 p-5"
          x-data="slotPicker({
              courtId: {{ $booking->court_id }},
              date: @js(old('date', $booking->play_date->format('Y-m-d'))),
              minDate: @js(today()->format('Y-m-d')),
              maxDate: @js(today()->addDays(config('booking.max_advance_days'))->format('Y-m-d')),
              fixedHours: {{ $booking->hours }},
              exclude: {{ $booking->id }},
              slotsUrl: @js(route('courts.slots', '__ID__')),
              voucherUrl: '',
          })">
        @csrf
        <label for="date" class="label">Tanggal baru</label>
        <input id="date" name="date" type="date" class="input" x-model="date" :min="minDate" :max="maxDate" required>
        <p class="label mt-5">Jam mulai baru</p>
        @include('partials.slot-grid')
        <input type="hidden" name="start" :value="selected[0]">
        <button class="btn btn-primary mt-5 w-full py-3" x-bind:disabled="!selected.length">Simpan jadwal baru</button>
    </form>
</div>
@endsection

@push('scripts')
    @include('partials.slot-picker-script')
@endpush
