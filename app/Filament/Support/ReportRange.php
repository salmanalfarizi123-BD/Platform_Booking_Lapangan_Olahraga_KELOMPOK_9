<?php

namespace App\Filament\Support;

use App\Models\Venue;
use App\Services\ReportService;
use Carbon\Carbon;

/** Membaca filter bulan + venue dashboard, dan memoisasi laporan agar widget tidak mengulang query. */
class ReportRange
{
    protected static array $cache = [];

    public static function ownerId(): ?int
    {
        $user = auth()->user();

        return $user->isAdmin() ? null : $user->id;
    }

    /** @return array{0: Carbon, 1: Carbon} awal dan akhir bulan yang dipilih */
    public static function range(?array $filters): array
    {
        try {
            $month = Carbon::createFromFormat('!Y-m', (string) ($filters['month'] ?? now()->format('Y-m'))) ?: now();
        } catch (\Throwable) {
            $month = now();
        }

        return [
            $month->copy()->startOfMonth()->startOfDay(),
            $month->copy()->endOfMonth()->endOfDay(),
        ];
    }

    public static function venueId(?array $filters): ?int
    {
        $id = (int) ($filters['venue_id'] ?? 0);

        return $id > 0 ? $id : null;
    }

        public static function monthLabel(Carbon $date, bool $withYear = true): string
    {
        $names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $names[$date->month - 1].($withYear ? ' '.$date->year : '');
    }

        /** @return array<string, string> 12 bulan pada tahun yang dipakai */
    public static function monthOptions(int $year = 2026): array
    {
        $options = [];

        for ($m = 1; $m <= 12; $m++) {
            $date = Carbon::create($year, $m, 1);
            $options[$date->format('Y-m')] = static::monthLabel($date, false);
        }

        return $options;
    }

    /** @return array<int, string> venue yang tersedia: sudah disetujui dan punya lapangan aktif (mitra: hanya miliknya) */
    public static function venueOptions(): array
    {
        return Venue::query()
            ->approved()
            ->whereHas('courts', fn ($q) => $q->where('is_active', true))
            ->when(static::ownerId(), fn ($q, $id) => $q->where('owner_id', $id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
    public static function report(?array $filters): array
    {
        [$from, $to] = static::range($filters);
        $venueId = static::venueId($filters);
        $key = (auth()->id() ?? 0).'|'.$from->toDateString().'|'.$to->toDateString().'|'.($venueId ?? 0);

        return static::$cache[$key] ??= app(ReportService::class)->build(static::ownerId(), $from, $to, $venueId);
    }
}