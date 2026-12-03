<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\VoucherResource\Pages;
use App\Models\Voucher;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|UnitEnum|null $navigationGroup = 'Pengguna & Promo';

    protected static ?string $modelLabel = 'Voucher';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('code')->label('Kode')->required()->maxLength(40)->alphaDash()->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn ($state) => strtoupper(trim($state))),
                TextInput::make('description')->label('Deskripsi')->maxLength(150),
                Select::make('type')->label('Tipe')->options(['percent' => 'Persen (%)', 'fixed' => 'Nominal (Rp)'])->required()->default('percent')->live(),
                TextInput::make('value')->label('Nilai')->numeric()->required()->minValue(1)
                    ->maxValue(fn ($get) => $get('type') === 'percent' ? 100 : 5000000),
                TextInput::make('max_discount')->label('Maks. diskon (Rp)')->numeric()->helperText('Hanya untuk tipe persen.'),
                TextInput::make('min_amount')->label('Min. transaksi (Rp)')->numeric()->default(0),
                TextInput::make('quota')->label('Kuota')->numeric()->helperText('Kosongkan = tak terbatas.'),
                Toggle::make('is_active')->label('Aktif')->default(true),
                DateTimePicker::make('starts_at')->label('Mulai berlaku'),
                DateTimePicker::make('ends_at')->label('Berakhir')->after('starts_at'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->weight('bold')->copyable()->description(fn (Voucher $r) => $r->description),
                TextColumn::make('label')->label('Potongan')->state(fn (Voucher $r) => $r->label),
                TextColumn::make('used')->label('Terpakai')->state(fn (Voucher $r) => $r->used.($r->quota ? ' / '.$r->quota : '')),
                TextColumn::make('ends_at')->label('Berakhir')->date('d M Y')->placeholder('Tanpa batas'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->before(function (DeleteAction $action, Voucher $record) {
                    if ($record->used > 0) {
                        Notification::make()->danger()->title('Voucher sudah pernah dipakai')->body('Nonaktifkan saja, jangan dihapus.')->send();
                        $action->halt();
                    }
                }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVouchers::route('/'),
            'create' => Pages\CreateVoucher::route('/create'),
            'edit' => Pages\EditVoucher::route('/{record}/edit'),
        ];
    }
}
