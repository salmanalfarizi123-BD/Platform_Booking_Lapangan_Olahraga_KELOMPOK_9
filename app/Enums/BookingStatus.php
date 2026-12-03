<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::Paid => 'Terkonfirmasi',
            self::CheckedIn => 'Sedang Main',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-100 text-amber-800',
            self::Paid => 'bg-turf-100 text-turf-800',
            self::CheckedIn => 'bg-sky-100 text-sky-800',
            self::Completed => 'bg-slate-200 text-slate-700',
            self::Cancelled => 'bg-red-100 text-red-700',
            self::Expired => 'bg-slate-100 text-slate-500',
        };
    }

    /** Status yang dihitung sebagai pendapatan. */
    public static function revenue(): array
    {
        return [self::Paid->value, self::CheckedIn->value, self::Completed->value];
    }
}
