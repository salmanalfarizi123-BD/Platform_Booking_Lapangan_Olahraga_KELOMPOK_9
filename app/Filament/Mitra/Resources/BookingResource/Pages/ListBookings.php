<?php

namespace App\Filament\Mitra\Resources\BookingResource\Pages;

use App\Exceptions\BookingException;
use App\Filament\Mitra\Resources\BookingResource;
use App\Models\Court;
use App\Services\BookingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manual')
                ->label('Booking manual (walk-in)')
                ->icon('heroicon-o-plus')
                ->modalHeading('Booking walk-in, dibayar tunai')
                ->modalSubmitActionLabel('Buat booking')
                ->schema([
                    Select::make('court_id')->label('Lapangan')->options(fn () => static::courtOptions())->required()->searchable(),
                    DatePicker::make('date')->label('Tanggal')->required()->default(today()->format('Y-m-d'))
                        ->minDate(today())->maxDate(today()->addDays(config('booking.max_advance_days'))),
                    Select::make('start')->label('Jam mulai')->options(static::hourOptions())->required(),
                    Select::make('duration')->label('Durasi')->options([1 => '1 jam', 2 => '2 jam', 3 => '3 jam', 4 => '4 jam'])->default(1)->required(),
                    TextInput::make('customer_name')->label('Nama pelanggan')->required()->maxLength(100),
                    TextInput::make('customer_phone')->label('Telepon')->tel()->maxLength(30),
                    Textarea::make('notes')->label('Catatan')->maxLength(300),
                ])
                ->action(function (array $data): void {
                    $court = Court::with('venue')->find($data['court_id']);
                    if (! $court || $court->venue->owner_id !== auth()->id()) {
                        Notification::make()->danger()->title('Lapangan tidak valid')->send();

                        return;
                    }

                    $start = (int) substr($data['start'], 0, 2);
                    $duration = (int) $data['duration'];
                    if ($start + $duration > 24) {
                        Notification::make()->danger()->title('Durasi melewati tengah malam')->body('Pecah menjadi dua booking pada hari yang berbeda.')->send();

                        return;
                    }

                    $hours = collect(range(0, $duration - 1))->map(fn ($i) => sprintf('%02d:00', $start + $i))->all();

                    try {
                        $booking = app(BookingService::class)->create(
                            $court,
                            Carbon::parse($data['date'])->startOfDay(),
                            $hours,
                            null,
                            null,
                            'full',
                            ['name' => $data['customer_name'], 'phone' => $data['customer_phone'] ?? null, 'notes' => $data['notes'] ?? null],
                        );
                        Notification::make()->success()->title('Booking dibuat')->body('Kode '.$booking->code.' · lunas tunai.')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title('Gagal membuat booking')->body($e->getMessage())->send();
                    }
                }),
        ];
    }

    protected static function courtOptions(): array
    {
        return Court::with('venue')
            ->where('is_active', true)
            ->whereHas('venue', fn ($q) => $q->approved()->where('owner_id', auth()->id()))
            ->get()
            ->mapWithKeys(fn (Court $c) => [$c->id => $c->venue->name.' – '.$c->name])
            ->all();
    }

    protected static function hourOptions(): array
    {
        return collect(range(0, 23))->mapWithKeys(fn ($h) => [sprintf('%02d:00', $h) => sprintf('%02d.00', $h)])->all();
    }
}
