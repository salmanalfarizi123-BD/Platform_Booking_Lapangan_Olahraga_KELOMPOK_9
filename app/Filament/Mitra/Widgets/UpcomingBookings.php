<?php

namespace App\Filament\Mitra\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingBookings extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $venueIds = auth()->user()->venues()->pluck('id');

        return $table
            ->heading('Jadwal mendatang')
            ->query(
                Booking::query()->with(['court', 'venue', 'user'])
                    ->whereIn('venue_id', $venueIds)
                    ->where('status', BookingStatus::Paid->value)
                    ->where('ends_at', '>=', now())
                    ->orderBy('starts_at')
            )
            ->columns([
                TextColumn::make('starts_at')->label('Jadwal')->dateTime('D, d M H:i'),
                TextColumn::make('court.name')->label('Lapangan'),
                TextColumn::make('customer_name')->label('Pelanggan')->state(fn (Booking $r) => $r->customer_label),
                TextColumn::make('hours')->label('Durasi')->suffix(' jam'),
                TextColumn::make('code')->label('Kode')->copyable(),
            ])
            ->paginated([5, 10]);
    }
}
