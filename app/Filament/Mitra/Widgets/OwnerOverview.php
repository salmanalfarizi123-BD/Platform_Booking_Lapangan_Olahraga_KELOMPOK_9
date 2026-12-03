<?php

namespace App\Filament\Mitra\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Review;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OwnerOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $venueIds = auth()->user()->venues()->pluck('id');
        $rating = Review::whereIn('venue_id', $venueIds)->avg('rating');

        return [
            Stat::make('Main hari ini', Booking::whereIn('venue_id', $venueIds)->whereDate('play_date', today())->whereIn('status', BookingStatus::revenue())->count().' booking'),
            Stat::make('Menunggu pembayaran', Booking::whereIn('venue_id', $venueIds)->where('status', BookingStatus::PendingPayment->value)->count().' booking')->color('warning'),
            Stat::make('Rating rata-rata', $rating ? number_format($rating, 1).' / 5' : 'Belum ada'),
        ];
    }
}
