<?php

namespace App\Filament\Mitra\Resources;

use App\Enums\VenueStatus;
use App\Filament\Mitra\Resources\VenueResource\Pages;
use App\Filament\Mitra\Resources\VenueResource\RelationManagers;
use App\Models\Venue;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|UnitEnum|null $navigationGroup = 'Usaha saya';

    protected static ?string $modelLabel = 'Venue';

    protected static ?string $pluralModelLabel = 'Venue & lapangan';

    protected static ?string $navigationLabel = 'Venue & lapangan';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('owner_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi venue')->columns(2)->columnSpanFull()
                ->description('Venue baru akan diverifikasi admin sebelum tampil di publik.')
                ->schema([
                    TextInput::make('name')->label('Nama venue')->required()->maxLength(120),
                    TextInput::make('phone')->label('Telepon venue')->tel(),
                    Textarea::make('description')->label('Deskripsi')->rows(4)->columnSpanFull(),
                    TextInput::make('address')->label('Alamat')->required()->maxLength(255),
                    TextInput::make('city')->label('Kota')->default(config('booking.city'))->readOnly()->required(),
                    TextInput::make('latitude')->numeric()->minValue(-90)->maxValue(90)->helperText('Klik kanan lokasi di Google Maps untuk menyalin koordinat.'),
                    TextInput::make('longitude')->numeric()->minValue(-180)->maxValue(180),
                    TimePicker::make('open_time')->label('Jam buka')->seconds(false)->required()->default('08:00'),
                    TimePicker::make('close_time')->label('Jam tutup')->seconds(false)->required()->default('23:00')->helperText('Isi 00:00 bila tutup tengah malam.'),
                    Select::make('facilities')->label('Fasilitas')->relationship('facilities', 'name')->multiple()->preload()->columnSpanFull(),
                    FileUpload::make('cover_image')->label('Foto sampul')->image()->imageEditor()->maxSize(3072)
                        ->disk('public')->directory('venues')->visibility('public')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')->label('')->disk('public')->square(),
                TextColumn::make('name')->label('Venue')->searchable()->sortable()->description(fn (Venue $r) => $r->address),
                TextColumn::make('city')->label('Kota'),
                TextColumn::make('courts_count')->counts('courts')->label('Lapangan'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => match ($state) {
                        VenueStatus::Approved => 'success',
                        VenueStatus::Rejected => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('rejection_note')->label('Catatan admin')->placeholder('–')->wrap(),
            ])
            ->recordActions([
                Action::make('open')->label('Lihat halaman')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Venue $record) => route('venues.show', $record))->openUrlInNewTab(),
                EditAction::make()->label('Kelola'),
            ]);
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\CourtsRelationManager::class,
            RelationManagers\PhotosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVenues::route('/'),
            'create' => Pages\CreateVenue::route('/create'),
            'edit' => Pages\EditVenue::route('/{record}/edit'),
        ];
    }
}
