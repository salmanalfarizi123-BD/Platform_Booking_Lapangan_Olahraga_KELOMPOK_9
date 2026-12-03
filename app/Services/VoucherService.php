<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Voucher;

class VoucherService
{
    /** @return array{0: Voucher, 1: int} voucher dan nominal diskon */
    public function apply(string $code, int $subtotal, bool $lock = false): array
    {
        $query = Voucher::where('code', strtoupper(trim($code)));
        if ($lock) {
            $query->lockForUpdate();
        }
        $voucher = $query->first();

        if (! $voucher || ! $voucher->is_active) {
            throw new BookingException('Kode voucher tidak ditemukan atau tidak aktif.');
        }
        if ($voucher->starts_at && $voucher->starts_at->isFuture()) {
            throw new BookingException('Voucher belum bisa digunakan.');
        }
        if ($voucher->ends_at && $voucher->ends_at->isPast()) {
            throw new BookingException('Voucher sudah kedaluwarsa.');
        }
        if ($voucher->quota !== null && $voucher->used >= $voucher->quota) {
            throw new BookingException('Kuota voucher sudah habis.');
        }
        if ($subtotal < $voucher->min_amount) {
            throw new BookingException('Minimal transaksi untuk voucher ini '.rupiah($voucher->min_amount).'.');
        }

        $discount = $voucher->type === 'percent'
            ? intdiv($subtotal * $voucher->value, 100)
            : $voucher->value;

        if ($voucher->type === 'percent' && $voucher->max_discount) {
            $discount = min($discount, $voucher->max_discount);
        }

        return [$voucher, min($discount, $subtotal)];
    }
}
