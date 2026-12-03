<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\RefundResource\Pages;
use App\Models\ActivityLog;
use App\Models\Refund;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RefundResource extends Resource
{
    protected static ?string $model = Refund::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $modelLabel = 'Refund';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Refund::where('status', 'pending')->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['booking.user', 'booking.venue', 'processor']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking.code')->label('Booking')->searchable()->copyable()->description(fn (Refund $r) => $r->booking->venue->name),
                TextColumn::make('customer')->label('Pemain')->state(fn (Refund $r) => $r->booking->customer_label)->description(fn (Refund $r) => $r->booking->customer_phone),
                TextColumn::make('amount')->label('Jumlah')->formatStateUsing(fn ($state) => rupiah($state))->weight('bold')->sortable(),
                TextColumn::make('reason')->label('Alasan')->wrap(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'processed' ? 'Selesai' : 'Menunggu')
                    ->color(fn ($state) => $state === 'processed' ? 'success' : 'warning'),
                TextColumn::make('processor.name')->label('Diproses oleh')->placeholder('–'),
                TextColumn::make('created_at')->label('Dicatat')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pending' => 'Menunggu', 'processed' => 'Selesai'])->default('pending'),
            ])
            ->recordActions([
                Action::make('process')->label('Tandai selesai')->icon('heroicon-o-check-circle')->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Pastikan dana sudah benar-benar dikembalikan ke pemain (lewat dashboard Midtrans atau transfer).')
                    ->visible(fn (Refund $record) => $record->status === 'pending')
                    ->action(function (Refund $record) {
                        $record->update(['status' => 'processed', 'processed_by' => auth()->id(), 'processed_at' => now()]);
                        ActivityLog::record('refund.processed', $record, 'Refund '.rupiah($record->amount).' untuk '.$record->booking->code);
                        Notification::make()->success()->title('Refund ditandai selesai')->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListRefunds::route('/')];
    }
}
