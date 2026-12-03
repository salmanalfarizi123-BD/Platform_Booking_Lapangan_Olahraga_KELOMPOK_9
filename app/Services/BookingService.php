<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\VenueStatus;
use App\Exceptions\BookingException;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\BookingNotification;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        protected AvailabilityService $availability,
        protected VoucherService $vouchers,
    ) {
    }

    /**
     * Buat booking baru.
     *
     * Perlindungan terhadap double booking berlapis:
     *  1. Row lock pada lapangan di dalam transaksi (serialisasi request yang berebut lapangan yang sama)
     *  2. Pengecekan ketersediaan di dalam lock
     *  3. Unique index booking_items.active_slot di database (jaring pengaman terakhir)
     *
     * @param  array<int,string>  $hours  contoh ['19:00','20:00']
     * @param  array|null  $manual  data pelanggan walk-in (name, phone, notes) bila dibuat oleh owner
     */
    public function create(
        Court $court,
        Carbon $date,
        array $hours,
        ?User $user = null,
        ?string $voucherCode = null,
        string $option = 'full',
        ?array $manual = null,
    ): Booking {
        $isManual = $manual !== null;
        $court->loadMissing('venue');

        $this->guardCourt($court, $date);
        $hours = $this->normalizeHours($hours);

        try {
            $booking = DB::transaction(function () use ($court, $date, $hours, $user, $voucherCode, $option, $manual, $isManual) {
                Court::whereKey($court->id)->lockForUpdate()->first();
                $this->expireStale($court->id);

                $slots = $this->pickSlots($court, $date, $hours);
                $subtotal = (int) collect($slots)->sum('price');

                $voucher = null;
                $discount = 0;
                if ($voucherCode) {
                    [$voucher, $discount] = $this->vouchers->apply($voucherCode, $subtotal, lock: true);
                }

                $total = max(0, $subtotal - $discount);
                $free = ! $isManual && $total === 0;
                $dueNow = $isManual || $free
                    ? 0
                    : ($option === 'dp' ? (int) ceil($total * config('booking.dp_percent') / 100) : $total);
                $settled = $isManual || $free;

                $booking = Booking::create([
                    'code' => $this->generateCode(),
                    'user_id' => $user?->id,
                    'venue_id' => $court->venue_id,
                    'court_id' => $court->id,
                    'customer_name' => $isManual ? $manual['name'] : $user?->name,
                    'customer_phone' => $isManual ? ($manual['phone'] ?? null) : $user?->phone,
                    'play_date' => $date->format('Y-m-d'),
                    'starts_at' => $slots[0]['start'],
                    'ends_at' => end($slots)['end'],
                    'hours' => count($slots),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total' => $total,
                    'platform_fee' => $isManual ? 0 : intdiv($total * config('booking.commission_percent'), 100),
                    'voucher_id' => $voucher?->id,
                    'payment_option' => $option === 'dp' && ! $isManual ? 'dp' : 'full',
                    'payment_method' => $isManual ? 'cash' : ($free ? 'voucher' : null),
                    'amount_due_now' => $dueNow,
                    'paid_amount' => $settled ? $total : 0,
                    'status' => $settled ? BookingStatus::Paid : BookingStatus::PendingPayment,
                    'is_manual' => $isManual,
                    'notes' => $manual['notes'] ?? null,
                    'expires_at' => $settled ? null : now()->addMinutes(config('booking.hold_minutes')),
                    'paid_at' => $settled ? now() : null,
                ]);

                foreach ($slots as $slot) {
                    BookingItem::create([
                        'booking_id' => $booking->id,
                        'court_id' => $court->id,
                        'slot_start' => $slot['start'],
                        'slot_end' => $slot['end'],
                        'price' => $slot['price'],
                        'active_slot' => $this->slotKey($court->id, $slot['start']),
                    ]);
                }

                if ($voucher) {
                    $voucher->increment('used');
                }

                ActivityLog::record('booking.created', $booking, ($isManual ? 'Booking manual ' : 'Booking baru ').$booking->code);

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BookingException('Slot baru saja dipesan pengguna lain. Silakan pilih jam lain.');
        }

        return $booking->load(['venue.owner', 'court', 'items']);
    }

    /** Jadwalkan ulang ke tanggal/jam lain pada lapangan yang sama (maksimal 1x, tanpa perubahan harga). */
    public function reschedule(Booking $booking, Carbon $date, string $startHour): Booking
    {
        return DB::transaction(function () use ($booking, $date, $startHour) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $booking->canBeRescheduled()) {
                throw new BookingException('Booking ini tidak dapat dijadwalkan ulang.');
            }

            $court = Court::with('venue')->findOrFail($booking->court_id);
            Court::whereKey($court->id)->lockForUpdate()->first();
            $this->guardCourt($court, $date);
            $this->expireStale($court->id);

            // Lepas slot lama dulu agar tidak bentrok dengan dirinya sendiri (rollback otomatis bila gagal).
            $booking->items()->update(['active_slot' => null]);

            $all = $this->availability->slots($court, $date)->values();
            $index = $all->search(fn ($s) => $s['time'] === $startHour);
            if ($index === false) {
                throw new BookingException('Jam mulai tidak valid.');
            }
            $hours = $all->slice($index, $booking->hours)->pluck('time')->all();
            if (count($hours) < $booking->hours) {
                throw new BookingException('Durasi bermain melebihi jam operasional.');
            }

            $slots = $this->pickSlots($court, $date, $hours);

            try {
                $booking->items()->delete();
                foreach ($slots as $slot) {
                    BookingItem::create([
                        'booking_id' => $booking->id,
                        'court_id' => $court->id,
                        'slot_start' => $slot['start'],
                        'slot_end' => $slot['end'],
                        'price' => $slot['price'],
                        'active_slot' => $this->slotKey($court->id, $slot['start']),
                    ]);
                }
            } catch (UniqueConstraintViolationException) {
                throw new BookingException('Slot tujuan baru saja dipesan pengguna lain.');
            }

            $booking->update([
                'play_date' => $date->format('Y-m-d'),
                'starts_at' => $slots[0]['start'],
                'ends_at' => end($slots)['end'],
                'rescheduled_count' => $booking->rescheduled_count + 1,
            ]);

            ActivityLog::record('booking.rescheduled', $booking, 'Jadwal dipindah ke '.$slots[0]['start']->format('d/m/Y H:i'));
            $this->notifyUser($booking, 'Jadwal diubah', 'Jadwal booking Anda berhasil dipindahkan.');

            return $booking->fresh(['venue', 'court', 'items']);
        });
    }

    /**
     * Batalkan booking. Mengembalikan nominal refund yang dicatat (0 bila tidak ada).
     * Pembatalan oleh pemain mengikuti kebijakan refund; oleh owner/admin selalu 100%.
     */
    public function cancel(Booking $booking, ?User $by = null, ?string $reason = null): int
    {
        return DB::transaction(function () use ($booking, $by, $reason) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::Paid], true)) {
                throw new BookingException('Booking ini tidak dapat dibatalkan.');
            }

            $refund = 0;
            if ($booking->status === BookingStatus::Paid && $booking->paid_amount > 0 && ! $booking->is_manual) {
                $byCustomer = $by && $by->id === $booking->user_id;
                $percent = $byCustomer ? $booking->refundPercent() : 100;
                $refund = intdiv($booking->paid_amount * $percent, 100);
            }

            $this->release($booking, BookingStatus::Cancelled, $reason ?: 'Dibatalkan');

            if ($refund > 0) {
                Refund::create([
                    'booking_id' => $booking->id,
                    'amount' => $refund,
                    'reason' => 'Pembatalan booking '.$booking->code,
                ]);
            }

            ActivityLog::record('booking.cancelled', $booking, 'Dibatalkan: '.($reason ?: '-'));
            $this->notifyUser($booking, 'Booking dibatalkan', $refund > 0
                ? 'Booking dibatalkan. Refund sebesar '.rupiah($refund).' akan diproses.'
                : 'Booking Anda telah dibatalkan.');

            return $refund;
        });
    }

    /** Dipanggil gateway setelah pembayaran sukses. */
    public function markPaid(Booking $booking, Payment $payment): void
    {
        DB::transaction(function () use ($booking, $payment) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status === BookingStatus::PendingPayment) {
                $booking->update([
                    'status' => BookingStatus::Paid,
                    'paid_amount' => $booking->paid_amount + $payment->gross_amount,
                    'paid_at' => now(),
                    'expires_at' => null,
                    'payment_method' => $payment->method ?? $booking->payment_method,
                ]);

                ActivityLog::record('booking.paid', $booking, 'Pembayaran '.rupiah($payment->gross_amount).' diterima');
                $booking->loadMissing(['venue.owner', 'court']);
                $this->notifyUser($booking, 'Pembayaran diterima', 'Pembayaran Anda berhasil. Tunjukkan e-ticket saat tiba di venue.', true);
                $this->notifyOwner($booking);

                return;
            }

            // Pembayaran masuk tetapi booking sudah batal/kedaluwarsa/dobel → wajib dikembalikan.
            Refund::create([
                'booking_id' => $booking->id,
                'amount' => $payment->gross_amount,
                'reason' => 'Pembayaran diterima saat status booking '.$booking->status->label().' ('.$payment->order_id.')',
            ]);
        });
    }

    public function checkIn(Booking $booking, bool $settleBalance = false): Booking
    {
        return DB::transaction(function () use ($booking, $settleBalance) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Paid) {
                throw new BookingException('Status booking: '.$booking->status->label().'. Check-in hanya untuk booking yang terkonfirmasi.');
            }
            if (now()->lt($booking->starts_at->copy()->subMinutes(30)) || now()->gt($booking->ends_at)) {
                throw new BookingException('Check-in hanya bisa dilakukan 30 menit sebelum jadwal sampai jadwal berakhir.');
            }
            if ($booking->balance_due > 0 && ! $settleBalance) {
                throw new BookingException('Masih ada sisa pembayaran '.rupiah($booking->balance_due).'. Centang "terima pelunasan" setelah menerima uang.');
            }

            $booking->update([
                'status' => BookingStatus::CheckedIn,
                'checked_in_at' => now(),
                'paid_amount' => $settleBalance ? $booking->total : $booking->paid_amount,
            ]);

            ActivityLog::record('booking.checked_in', $booking, 'Check-in '.$booking->code);

            return $booking;
        });
    }

    /** Lepas slot dari booking pending yang melewati batas bayar. */
    public function expireStale(?int $courtId = null): int
    {
        $query = Booking::query()
            ->where('status', BookingStatus::PendingPayment->value)
            ->where('expires_at', '<', now());

        if ($courtId) {
            $query->where('court_id', $courtId);
        }

        $count = 0;
        foreach ($query->get() as $booking) {
            $this->release($booking, BookingStatus::Expired, 'Batas waktu pembayaran habis');
            $this->notifyUser($booking, 'Booking kedaluwarsa', 'Batas waktu pembayaran habis sehingga slot dilepas kembali.');
            $count++;
        }

        return $count;
    }

    /** Tandai booking yang jadwalnya sudah lewat sebagai selesai. */
    public function completeFinished(): int
    {
        return Booking::query()
            ->whereIn('status', [BookingStatus::Paid->value, BookingStatus::CheckedIn->value])
            ->where('ends_at', '<', now())
            ->update(['status' => BookingStatus::Completed->value]);
    }

    // ------------------------------------------------------------------

    protected function release(Booking $booking, BookingStatus $status, ?string $reason): void
    {
        $booking->items()->update(['active_slot' => null]);

        if ($booking->voucher_id) {
            Voucher::where('id', $booking->voucher_id)->where('used', '>', 0)->decrement('used');
        }

        $booking->payments()
            ->where('status', PaymentStatus::Pending->value)
            ->update(['status' => PaymentStatus::Expired->value]);

        $booking->update([
            'status' => $status,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);
    }

    /** @return array<int, array{time:string,label:string,start:Carbon,end:Carbon,price:int,status:string}> */
    protected function pickSlots(Court $court, Carbon $date, array $hours): array
    {
        $available = $this->availability->slots($court, $date)->keyBy('time');
        $picked = [];
        $previous = null;

        foreach ($hours as $hour) {
            $slot = $available->get($hour);

            if (! $slot) {
                throw new BookingException("Jam {$hour} berada di luar jam operasional venue.");
            }
            if ($slot['status'] !== 'available') {
                throw new BookingException("Jam {$hour} sudah tidak tersedia. Silakan pilih jam lain.");
            }
            if ($previous && ! $previous['end']->equalTo($slot['start'])) {
                throw new BookingException('Jam yang dipilih harus berurutan.');
            }

            $picked[] = $slot;
            $previous = $slot;
        }

        return $picked;
    }

    protected function guardCourt(Court $court, Carbon $date): void
    {
        if (! $court->is_active || $court->venue->status !== VenueStatus::Approved) {
            throw new BookingException('Lapangan ini sedang tidak menerima booking.');
        }

        if ($date->copy()->startOfDay()->lt(today()) || $date->copy()->startOfDay()->gt(today()->addDays(config('booking.max_advance_days')))) {
            throw new BookingException('Tanggal booking maksimal '.config('booking.max_advance_days').' hari ke depan.');
        }
    }

    protected function normalizeHours(array $hours): array
    {
        $hours = array_values(array_unique(array_map('strval', $hours)));
        sort($hours);

        if (! $hours) {
            throw new BookingException('Pilih minimal satu jam bermain.');
        }
        if (count($hours) > config('booking.max_hours')) {
            throw new BookingException('Maksimal '.config('booking.max_hours').' jam per booking.');
        }
        foreach ($hours as $hour) {
            if (! preg_match('/^([01]\d|2[0-3]):00$/', $hour)) {
                throw new BookingException('Format jam tidak valid.');
            }
        }

        return $hours;
    }

    protected function slotKey(int $courtId, Carbon $start): string
    {
        return $courtId.'|'.$start->format('Y-m-d H:i');
    }

    protected function generateCode(): string
    {
        do {
            $code = 'PLF'.now()->format('ymd').strtoupper(Str::random(4));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }

    protected function notifyUser(Booking $booking, string $title, string $message, bool $attachInvoice = false): void
    {
        if (! $booking->user_id) {
            return;
        }

        try {
            $booking->loadMissing(['user', 'venue', 'court']);
            $booking->user->notify(new BookingNotification($booking, $title, $message, $attachInvoice));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function notifyOwner(Booking $booking): void
    {
        try {
            $owner = $booking->venue->owner;
            $owner?->notify(new BookingNotification(
                $booking,
                'Booking baru masuk',
                $booking->customer_label.' memesan '.$booking->court->name.' ('.$booking->hours.' jam).'
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
