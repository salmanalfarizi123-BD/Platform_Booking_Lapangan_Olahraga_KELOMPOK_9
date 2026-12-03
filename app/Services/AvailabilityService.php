<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\BookingItem;
use App\Models\Court;
use App\Models\Venue;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class AvailabilityService
{
    public function __construct(protected PricingService $pricing)
    {
    }

    /**
     * Daftar slot per jam untuk satu lapangan pada satu tanggal.
     * status: available | booked | blocked | past
     */
    public function slots(Court $court, CarbonInterface $date, ?int $excludeBookingId = null): Collection
    {
        [$open, $close] = $this->operatingHours($court->venue, $date);

        $dayStart = Carbon::parse($date->format('Y-m-d'))->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();

        // Slot yang sedang ditahan: booking aktif, atau pending yang belum kedaluwarsa.
        $booked = BookingItem::query()
            ->where('court_id', $court->id)
            ->whereNotNull('active_slot')
            ->when($excludeBookingId, fn ($q) => $q->where('booking_id', '!=', $excludeBookingId))
            ->whereBetween('slot_start', [$dayStart, $dayEnd])
            ->whereHas('booking', function ($q) {
                $q->where(function ($w) {
                    $w->where('status', '!=', 'pending_payment')
                        ->orWhere('expires_at', '>', now());
                });
            })
            ->pluck('slot_start')
            ->map(fn ($d) => Carbon::parse($d)->format('H:i'))
            ->all();

        $blocked = BlockedSlot::where('court_id', $court->id)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get();

        $slots = collect();
        $cursor = $open->copy();

        while ($cursor->copy()->addHour()->lte($close)) {
            $start = $cursor->copy();
            $end = $start->copy()->addHour();

            $status = 'available';
            if ($start->lte(now())) {
                $status = 'past';
            } elseif (in_array($start->format('H:i'), $booked, true)) {
                $status = 'booked';
            } elseif ($blocked->contains(fn ($b) => $b->starts_at < $end && $b->ends_at > $start)) {
                $status = 'blocked';
            }

            $slots->push([
                'time' => $start->format('H:i'),
                'label' => $start->format('H.i').' – '.$end->format('H.i'),
                'start' => $start,
                'end' => $end,
                'price' => $this->pricing->slotPrice($court, $start),
                'status' => $status,
            ]);

            $cursor->addHour();
        }

        return $slots;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function operatingHours(Venue $venue, CarbonInterface $date): array
    {
        $day = $date->format('Y-m-d');
        $open = Carbon::parse($day.' '.$venue->open_time);
        $close = Carbon::parse($day.' '.$venue->close_time);

        if ($close->lte($open)) {
            $close->addDay(); // tutup tengah malam / lewat tengah malam
        }

        return [$open, $close];
    }

    /**
     * Ringkasan jam berikutnya untuk satu venue (kosong bila ADA lapangan yang kosong). Di-cache 60 detik;
     * hanya petunjuk di daftar, widget booking tetap memakai data real-time.
     *
     * @return array<int, array{time:string, free:bool}>
     */
    public function venueStrip(Venue $venue, int $count = 8): array
    {
        return Cache::remember('strip:'.$venue->id, 60, function () use ($venue, $count) {
            $venue->loadMissing('courts');
            $today = now()->startOfDay();
            $union = [];

            foreach ($venue->courts->where('is_active', true) as $court) {
                $court->setRelation('venue', $venue);
                foreach ($this->slots($court, $today) as $slot) {
                    if ($slot['status'] === 'past') {
                        continue;
                    }
                    $union[$slot['time']] = ($union[$slot['time']] ?? false) || $slot['status'] === 'available';
                }
            }

            ksort($union);

            return collect($union)->take($count)->map(fn ($free, $time) => ['time' => $time, 'free' => $free])->values()->all();
        });
    }

    public function attachStrips(iterable $venues): void
    {
        foreach ($venues as $venue) {
            $venue->strip = $this->venueStrip($venue);
        }
    }

    /**
     * Data papan jadwal beranda: beberapa lapangan x 8 jam ke depan.
     * Setelah pukul 21.00 papan menampilkan jadwal besok.
     */
    public function board(iterable $venues, int $maxRows = 5, int $columns = 8): array
    {
        $now = now();
        $date = $now->hour >= 21 ? today()->addDay() : today();
        $start = $date->isToday() ? $now->copy()->addHour()->hour : 8;
        $start = max(6, min($start, 24 - $columns));
        $hours = collect(range($start, $start + $columns - 1))->map(fn ($h) => sprintf('%02d:00', $h))->all();

        $rows = [];
        foreach ($venues as $venue) {
            foreach ($venue->courts->where('is_active', true)->take(2) as $court) {
                if (count($rows) >= $maxRows) {
                    break 2;
                }
                $court->setRelation('venue', $venue);
                $cells = $this->slots($court, $date)->keyBy('time')
                    ->map(fn ($s) => ['status' => $s['status'], 'price' => $s['price']])->all();
                $rows[] = ['venue' => $venue, 'court' => $court, 'cells' => $cells];
            }
        }

        return ['date' => $date, 'hours' => $hours, 'rows' => $rows];
    }
}
