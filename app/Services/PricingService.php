<?php

namespace App\Services;

use App\Models\Court;
use Carbon\CarbonInterface;

class PricingService
{
    /** Harga satu slot 1 jam: prime hour > weekend > reguler. */
    public function slotPrice(Court $court, CarbonInterface $slotStart): int
    {
        $time = $slotStart->format('H:i');

        if ($court->price_prime && $court->prime_start && $court->prime_end) {
            $start = substr($court->prime_start, 0, 5);
            $end = substr($court->prime_end, 0, 5);
            if ($time >= $start && $time < $end) {
                return (int) $court->price_prime;
            }
        }

        if ($court->price_weekend && $slotStart->isWeekend()) {
            return (int) $court->price_weekend;
        }

        return (int) $court->price_regular;
    }
}
