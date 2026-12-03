<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ReportRange;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $r = ReportRange::report($this->pageFilters);
        $isAdmin = auth()->user()->isAdmin();

        return [
            Stat::make($isAdmin ? 'Nilai transaksi (GMV)' : 'Pendapatan kotor', rupiah($r['gross']))
                ->description($r['from']->translatedFormat('d M').' – '.$r['to']->translatedFormat('d M Y')),
            Stat::make($isAdmin ? 'Pendapatan platform' : 'Bersih setelah biaya platform', rupiah($isAdmin ? $r['fee'] : $r['net']))
                ->description('Komisi '.config('booking.commission_percent').'%'),
            Stat::make('Jumlah booking', $r['bookings']),
            Stat::make('Jam terjual', $r['hours']),
        ];
    }
}
