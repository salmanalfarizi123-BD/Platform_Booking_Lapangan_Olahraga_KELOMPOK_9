<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Support\ReportRange;
use App\Models\Booking;
use App\Models\Venue;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Filament\Tables\Columns\Summarizers\Sum;

class TransactionsTable extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        [$from, $to] = ReportRange::range($this->pageFilters);
        $ownerId = ReportRange::ownerId();
        $venueId = ReportRange::venueId($this->pageFilters);
        $venueName = $venueId ? Venue::withTrashed()->find($venueId)?->name : null;

        return $table
            ->heading('Rekap transaksi – '.ReportRange::monthLabel($from).($venueName ? ' · '.$venueName : ''))
            ->query(
                Booking::query()
                    ->with(['venue', 'court', 'user'])
                    ->whereIn('status', BookingStatus::revenue())
                    ->whereBetween('play_date', [$from->toDateString(), $to->toDateString()])
                    ->when($ownerId, fn ($q) => $q->whereIn('venue_id', Venue::withTrashed()->where('owner_id', $ownerId)->select('id')))
                    ->when($venueId, fn ($q) => $q->where('venue_id', $venueId))
            )
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                TextColumn::make('customer_name')->label('Pelanggan')->state(fn (Booking $r) => $r->customer_label)->searchable(),
                TextColumn::make('venue.name')->label('Venue'),
                TextColumn::make('court.name')->label('Lapangan'),
                TextColumn::make('play_date')->label('Tanggal main')->date('d M Y')->sortable(),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => rupiah($state))->sortable()
                    ->summarize(Sum::make()->label('Jumlah')->formatStateUsing(fn ($state) => rupiah($state))),
                TextColumn::make('platform_fee')->label('Biaya platform')->formatStateUsing(fn ($state) => rupiah($state))
                    ->summarize(Sum::make()->label('Jumlah')->formatStateUsing(fn ($state) => rupiah($state))),
            ])
            ->defaultSort('play_date', 'desc')
            ->paginated([10, 25, 50]);
    }
}
