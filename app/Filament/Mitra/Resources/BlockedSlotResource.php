<?php

namespace App\Filament\Mitra\Resources;

use App\Filament\Mitra\Resources\BlockedSlotResource\Pages;
use App\Models\BlockedSlot;
use App\Models\Court;
use App\Models\Venue;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BlockedSlotResource extends Resource
{
    protected static ?string $model = BlockedSlot::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static string|UnitEnum|null $navigationGroup = 'Usaha saya';

    protected static ?string $modelLabel = 'Blokir slot';

    protected static ?string $pluralModelLabel = 'Blokir slot';

    protected static ?string $navigationLabel = 'Blokir slot';

    protected static ?int $navigationSort = 4;

    public static function ownedCourtIds()
    {
        return Court::withTrashed()
            ->whereIn('venue_id', Venue::withTrashed()->where('owner_id', auth()->id())->select('id'))
            ->select('id');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('court.venue')->whereIn('court_id', static::ownedCourtIds());
    }

    public static function courtOptions(): array
    {
        return Court::with('venue')
            ->whereIn('venue_id', Venue::where('owner_id', auth()->id())->select('id'))
            ->get()
            ->mapWithKeys(fn (Court $c) => [$c->id => $c->venue->name.' – '.$c->name])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('court_id')->label('Lapangan')->options(fn () => static::courtOptions())->required()->searchable(),
            DateTimePicker::make('starts_at')->label('Mulai')->seconds(false)->required(),
            DateTimePicker::make('ends_at')->label('Selesai')->seconds(false)->required()->after('starts_at'),
            TextInput::make('reason')->label('Alasan')->maxLength(150)->placeholder('Perawatan lantai, turnamen internal, dll.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('court.name')->label('Lapangan')->description(fn (BlockedSlot $r) => $r->court->venue->name),
                TextColumn::make('starts_at')->label('Mulai')->dateTime('D, d M Y H:i')->sortable(),
                TextColumn::make('ends_at')->label('Selesai')->dateTime('D, d M Y H:i'),
                TextColumn::make('reason')->label('Alasan')->placeholder('–'),
            ])
            ->recordActions([DeleteAction::make()->label('Buka blokir')])
            ->defaultSort('starts_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBlockedSlots::route('/')];
    }
}
