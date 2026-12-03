<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ReportRange;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class CourtRevenueChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    public function getHeading(): ?string
    {
        return 'Pendapatan per lapangan';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $rows = ReportRange::report($this->pageFilters)['byCourt']->take(8);

        return [
            'datasets' => [[
                'label' => 'Pendapatan',
                'data' => $rows->pluck('revenue')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => ['#0a3a29', '#126444', '#167d54', '#1f9d6a', '#ff5b2e', '#f5c431', '#aee4c8', '#64748b'],
            ]],
            'labels' => $rows->map(fn ($r) => $r->venue.' – '.$r->court)->all(),
        ];
    }
}
