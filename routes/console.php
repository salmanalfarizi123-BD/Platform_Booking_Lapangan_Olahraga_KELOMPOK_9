<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('bookings:complete')->everyFiveMinutes()->withoutOverlapping();
