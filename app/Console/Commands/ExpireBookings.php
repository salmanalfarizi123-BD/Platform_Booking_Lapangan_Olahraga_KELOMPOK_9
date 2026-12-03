<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Lepas slot dari booking yang belum dibayar dan melewati batas waktu';

    public function handle(BookingService $service): int
    {
        $this->info($service->expireStale().' booking kedaluwarsa dilepas.');

        return self::SUCCESS;
    }
}
