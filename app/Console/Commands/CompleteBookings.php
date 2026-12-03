<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class CompleteBookings extends Command
{
    protected $signature = 'bookings:complete';

    protected $description = 'Tandai booking yang jadwalnya sudah lewat sebagai selesai';

    public function handle(BookingService $service): int
    {
        $this->info($service->completeFinished().' booking ditandai selesai.');

        return self::SUCCESS;
    }
}
