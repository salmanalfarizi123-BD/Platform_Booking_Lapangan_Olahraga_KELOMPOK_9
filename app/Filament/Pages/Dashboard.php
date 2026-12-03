<?php

namespace App\Filament\Pages;

use App\Filament\Support\ReportRange;
use App\Models\Venue;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Dashboard + laporan: filter bulan dan venue memengaruhi semua widget dan ekspor. */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

        public function filtersForm(Schema $schema): Schema
    {
        $currentMonth = now()->format('Y-m');

        return $schema->components([
            Section::make()->schema([
                Select::make('month')
                    ->label('2026')
                    ->options(ReportRange::monthOptions())
                    ->default(array_key_exists($currentMonth, ReportRange::monthOptions()) ? $currentMonth : '2026-12')
                    ->selectablePlaceholder(false),
                Select::make('venue_id')
                    ->label('Venue')
                    ->placeholder('Semua venue')
                    ->options(fn (): array => ReportRange::venueOptions())
                    ->searchable(),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('csv')->label('Ekspor Excel (CSV)')->icon('heroicon-o-table-cells')->color('gray')
                ->url(fn (): string => $this->exportUrl('csv')),
            Action::make('pdf')->label('Ekspor PDF')->icon('heroicon-o-document-arrow-down')->color('gray')
                ->url(fn (): string => $this->exportUrl('pdf')),
        ];
    }

    protected function exportUrl(string $format): string
    {
        [$from, $to] = ReportRange::range($this->filters);

        return route('reports.export', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'venue_id' => ReportRange::venueId($this->filters),
            'format' => $format,
        ]);
    }
}