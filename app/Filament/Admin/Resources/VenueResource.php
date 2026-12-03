<?php

namespace App\Filament\Admin\Resources;

use App\Enums\VenueStatus;
use App\Filament\Admin\Resources\VenueResource\Pages;
use App\Models\ActivityLog;
use App\Models\Venue;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $modelLabel = 'Venue';

    protected static ?string $pluralModelLabel = 'Venue';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Venue::where('status', VenueStatus::Pending->value)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function statusOptions(): array
    {
        return collect(VenueStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi venue')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama venue')->required()->maxLength(120),
                Select::make('owner_id')->label('Mitra')->relationship('owner', 'name')->searchable()->preload()->required(),
                Textarea::make('description')->label('Deskripsi')->rows(4)->columnSpanFull(),
                TextInput::make('address')->label('Alamat')->required(),
                TextInput::make('city')->label('Kota')->default(config('booking.city'))->readOnly()->required(),
                TextInput::make('latitude')->numeric(),
                TextInput::make('longitude')->numeric(),
                TextInput::make('phone')->label('Telepon')->tel(),
                Select::make('facilities')->label('Fasilitas')->relationship('facilities', 'name')->multiple()->preload(),
                TimePicker::make('open_time')->label('Jam buka')->seconds(false)->required(),
                TimePicker::make('close_time')->label('Jam tutup')->seconds(false)->required(),
                FileUpload::make('cover_image')->label('Foto sampul')->image()->disk('public')->directory('venues')->visibility('public'),
            ]),
            Section::make('Verifikasi')->columns(2)->columnSpanFull()->schema([
                Select::make('status')->options(static::statusOptions())->required(),
                TextInput::make('rejection_note')->label('Catatan penolakan'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')->label('')->disk('public')->square(),
                TextColumn::make('name')->label('Venue')->searchable()->sortable()->description(fn (Venue $r) => $r->address),
                TextColumn::make('owner.name')->label('Mitra')->searchable(),
                TextColumn::make('city')->label('Kota')->sortable(),
                TextColumn::make('courts_count')->counts('courts')->label('Lapangan'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => match ($state) {
                        VenueStatus::Approved => 'success',
                        VenueStatus::Rejected => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Diajukan')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(static::statusOptions()),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon('heroicon-o-check-circle')->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Venue $record) => $record->status !== VenueStatus::Approved)
                    ->action(function (Venue $record) {
                        $record->update(['status' => VenueStatus::Approved, 'rejection_note' => null]);
                        ActivityLog::record('venue.approved', $record, 'Venue disetujui: '.$record->name);
                        Notification::make()->success()->title('Venue disetujui dan tampil di publik')->send();
                    }),
                Action::make('reject')->label('Tolak')->icon('heroicon-o-x-circle')->color('danger')
                    ->modalHeading('Tolak venue')
                    ->schema([Textarea::make('note')->label('Alasan penolakan')->required()->maxLength(255)])
                    ->visible(fn (Venue $record) => $record->status !== VenueStatus::Rejected)
                    ->action(function (Venue $record, array $data) {
                        $record->update(['status' => VenueStatus::Rejected, 'rejection_note' => $data['note']]);
                        ActivityLog::record('venue.rejected', $record, 'Venue ditolak: '.$record->name);
                        Notification::make()->warning()->title('Venue ditolak')->send();
                    }),
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVenues::route('/'),
            'edit' => Pages\EditVenue::route('/{record}/edit'),
        ];
    }
}
