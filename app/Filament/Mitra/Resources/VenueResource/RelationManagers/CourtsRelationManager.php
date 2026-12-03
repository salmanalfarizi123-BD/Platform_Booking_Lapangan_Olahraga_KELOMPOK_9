<?php

namespace App\Filament\Mitra\Resources\VenueResource\RelationManagers;

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\Court;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CourtsRelationManager extends RelationManager
{
    protected static string $relationship = 'courts';

    protected static ?string $title = 'Lapangan & tarif';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama lapangan')->required()->maxLength(80)->placeholder('Lapangan A'),
            Select::make('sport')->label('Olahraga')
                ->options(collect(Sport::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all())->required(),
            TextInput::make('surface')->label('Jenis lantai')->maxLength(60)
                ->datalist(['Vinyl', 'Sintetis', 'Interlock', 'Parquet', 'Karpet Vinyl', 'Kayu', 'Beton']),
            Toggle::make('is_active')->label('Aktif dan bisa dibooking')->default(true)->inline(false),
            TextInput::make('price_regular')->label('Harga reguler / jam')->numeric()->prefix('Rp')->required()->minValue(1000)->maxValue(10000000),
            TextInput::make('price_weekend')->label('Harga weekend / jam')->numeric()->prefix('Rp')->minValue(1000)->maxValue(10000000)
                ->helperText('Sabtu–Minggu. Kosongkan bila sama dengan reguler.'),
            TextInput::make('price_prime')->label('Harga jam ramai / jam')->numeric()->prefix('Rp')->minValue(1000)->maxValue(10000000)->live(onBlur: true)
                ->helperText('Mengalahkan harga weekend pada rentang jam di bawah.'),
            TimePicker::make('prime_start')->label('Jam ramai mulai')->seconds(false)
                ->required(fn (Get $get): bool => filled($get('price_prime'))),
            TimePicker::make('prime_end')->label('Jam ramai selesai')->seconds(false)->after('prime_start')
                ->required(fn (Get $get): bool => filled($get('price_prime'))),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Lapangan')->searchable()->weight('bold'),
                TextColumn::make('sport')->label('Olahraga')->badge()->formatStateUsing(fn ($state) => $state->label())->color('gray')
                    ->description(fn (Court $r) => $r->surface),
                TextColumn::make('price_regular')->label('Reguler')->formatStateUsing(fn ($state) => rupiah($state)),
                TextColumn::make('price_weekend')->label('Weekend')->formatStateUsing(fn ($state) => $state ? rupiah($state) : '–'),
                TextColumn::make('price_prime')->label('Jam ramai')
                    ->formatStateUsing(fn ($state) => $state ? rupiah($state) : '–')
                    ->description(fn (Court $r) => $r->price_prime ? substr($r->prime_start, 0, 5).'–'.substr($r->prime_end, 0, 5) : null),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->headerActions([CreateAction::make()->label('Tambah lapangan')])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->before(function (DeleteAction $action, Court $record) {
                    $hasUpcoming = $record->bookings()
                        ->whereIn('status', [BookingStatus::PendingPayment->value, BookingStatus::Paid->value])
                        ->where('ends_at', '>', now())->exists();

                    if ($hasUpcoming) {
                        Notification::make()->danger()->title('Lapangan masih memiliki booking aktif')->send();
                        $action->halt();
                    }
                }),
            ]);
    }
}
