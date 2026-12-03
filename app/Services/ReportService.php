<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Venue;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ReportService
{
    /**
     * @param  int|null  $ownerId  null = seluruh platform (admin)
     */
   public function build(?int $ownerId, Carbon $from, Carbon $to, ?int $venueId = null): array
    {
        $base = Booking::query()
            ->whereIn('bookings.status', BookingStatus::revenue())
            ->whereBetween('bookings.play_date', [$from->toDateString(), $to->toDateString()]);

        if ($ownerId) {
            $base->whereIn('bookings.venue_id', Venue::withTrashed()->where('owner_id', $ownerId)->select('id'));
        }

        // Filter per tempat (venue) dan per lapangan
        if ($venueId) {
            $base->where('bookings.venue_id', $venueId);
        }

        if ($venueId) {
            $base->where('bookings.venue_id', $venueId);
        }

        if ($venueId) {
            $base->where('bookings.venue_id', $venueId);
        }

        $totals = (clone $base)
            ->selectRaw('count(*) as bookings, coalesce(sum(bookings.total),0) as gross, coalesce(sum(bookings.platform_fee),0) as fee, coalesce(sum(bookings.hours),0) as hours')
            ->first();

        $daily = (clone $base)
            ->selectRaw('bookings.play_date as day, sum(bookings.total) as revenue, count(*) as bookings')
            ->groupBy('bookings.play_date')
            ->get()
            ->mapWithKeys(fn ($r) => [Carbon::parse($r->day)->toDateString() => $r]);

        $series = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $key = $day->toDateString();
            $series[] = [
                'label' => $day->format('d M'),
                'revenue' => (int) ($daily[$key]->revenue ?? 0),
                'bookings' => (int) ($daily[$key]->bookings ?? 0),
            ];
        }

        $byCourt = (clone $base)
            ->join('courts', 'courts.id', '=', 'bookings.court_id')
            ->join('venues', 'venues.id', '=', 'bookings.venue_id')
            ->selectRaw('venues.name as venue, courts.name as court, count(*) as bookings, sum(bookings.hours) as hours, sum(bookings.total) as revenue')
            ->groupBy('venues.id', 'venues.name', 'courts.id', 'courts.name')
            ->orderByDesc('revenue')
            ->get();

        $rows = (clone $base)->with(['venue', 'court', 'user'])->orderBy('bookings.play_date')->get();

        $gross = (int) $totals->gross;
        $fee = (int) $totals->fee;

        return [
            'from' => $from,
            'to' => $to,
            'venueName' => $venueId ? Venue::withTrashed()->find($venueId)?->name : null,
            'bookings' => (int) $totals->bookings,
            'hours' => (int) $totals->hours,
            'gross' => $gross,
            'fee' => $fee,
            'net' => $gross - $fee,
            'series' => $series,
            'byCourt' => $byCourt,
            'rows' => $rows,
        ];
    }
}
