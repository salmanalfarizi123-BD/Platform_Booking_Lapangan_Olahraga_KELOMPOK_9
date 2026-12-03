<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ReportRange;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class RevenueChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Pendapatan per hari';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $series = collect(ReportRange::report($this->pageFilters)['series']);

        return [
            'datasets' => [['label' => 'Pendapatan (Rp)', 'data' => $series->pluck('revenue')->all()]],
            'labels' => $series->pluck('label')->all(),
        ];
    }
}
