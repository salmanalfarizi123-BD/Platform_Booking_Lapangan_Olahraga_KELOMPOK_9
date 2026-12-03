<?php

namespace App\Filament\Mitra\Resources;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Filament\Mitra\Resources\BookingResource\Pages;
use App\Filament\Support\BookingUi;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\BookingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Usaha saya';

    protected static ?string $modelLabel = 'Booking';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['venue', 'court', 'user'])
            ->whereIn('venue_id', Venue::withTrashed()->where('owner_id', auth()->id())->select('id'));
    }

    public static function infolist(Schema $schema): Schema
    {
        return BookingUi::infolist($schema);
    }

    public static function checkInAction(): Action
    {
        return Action::make('checkin')
            ->label('Check-in')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->modalHeading('Check-in pemain')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Paid)
            ->schema(fn (Booking $record): array => $record->balance_due > 0
                ? [Checkbox::make('settle')->label('Saya sudah menerima pelunasan '.rupiah($record->balance_due).' dari pemain')->accepted()]
                : [])
            ->action(function (Booking $record, array $data): void {
                try {
                    app(BookingService::class)->checkIn($record, (bool) ($data['settle'] ?? false));
                    Notification::make()->success()->title('Check-in berhasil')->send();
                } catch (BookingException $e) {
                    Notification::make()->danger()->title('Check-in ditolak')->body($e->getMessage())->send();
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(BookingUi::columns())
            ->filters(BookingUi::filters())
            ->recordActions([
                ViewAction::make(),
                static::checkInAction(),
                BookingUi::cancelAction(),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'view' => Pages\ViewBooking::route('/{record}'),
        ];
    }
}
