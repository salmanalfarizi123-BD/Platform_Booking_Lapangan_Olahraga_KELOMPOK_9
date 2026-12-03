<?php

namespace App\Filament\Support;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Services\BookingService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/** Komponen tabel/infolist booking yang dipakai bersama panel admin dan panel mitra. */
class BookingUi
{
    public static function statusColor(BookingStatus $status): string
    {
        return match ($status) {
            BookingStatus::PendingPayment => 'warning',
            BookingStatus::Paid => 'success',
            BookingStatus::CheckedIn => 'info',
            BookingStatus::Completed, BookingStatus::Expired => 'gray',
            BookingStatus::Cancelled => 'danger',
        };
    }

    public static function columns(): array
    {
        return [
            TextColumn::make('code')->label('Kode')->searchable()->copyable()->weight('bold'),
            TextColumn::make('customer_name')->label('Pelanggan')
                ->state(fn (Booking $r) => $r->customer_label)
                ->description(fn (Booking $r) => $r->customer_phone)
                ->searchable(),
            TextColumn::make('venue.name')->label('Venue')->description(fn (Booking $r) => $r->court->name),
            TextColumn::make('starts_at')->label('Jadwal')->dateTime('D, d M Y')
                ->description(fn (Booking $r) => $r->starts_at->format('H.i').'–'.$r->ends_at->format('H.i'))
                ->sortable(),
            TextColumn::make('total')->label('Total')->sortable()
                ->formatStateUsing(fn ($state) => rupiah($state))
                ->description(fn (Booking $r) => $r->paid_amount > 0 && $r->balance_due > 0 ? 'Sisa '.rupiah($r->balance_due) : null),
            TextColumn::make('status')->label('Status')->badge()
                ->formatStateUsing(fn ($state) => $state->label())
                ->color(fn ($state) => static::statusColor($state)),
        ];
    }

    public static function filters(): array
    {
        return [
            SelectFilter::make('status')->label('Status')
                ->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            Filter::make('play_date')->label('Tanggal main')
                ->schema([
                    DatePicker::make('from')->label('Dari'),
                    DatePicker::make('until')->label('Sampai'),
                ])
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('play_date', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('play_date', '<=', $d))),
        ];
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->modalHeading('Batalkan booking?')
            ->modalDescription('Pelanggan akan mendapat refund 100% dari jumlah yang sudah dibayar (dicatat untuk diproses admin).')
            ->schema([Textarea::make('reason')->label('Alasan')->maxLength(200)->required()])
            ->visible(fn (Booking $record): bool => $record->canBeCancelled())
            ->action(function (Booking $record, array $data): void {
                try {
                    $refund = app(BookingService::class)->cancel($record, auth()->user(), $data['reason'] ?? 'Dibatalkan oleh pengelola');
                    Notification::make()->success()->title('Booking dibatalkan')
                        ->body($refund > 0 ? 'Refund '.rupiah($refund).' dicatat.' : null)->send();
                } catch (BookingException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('code')->label('Kode')->copyable(),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => static::statusColor($state)),
                TextEntry::make('customer_label')->label('Pelanggan'),
                TextEntry::make('customer_phone')->label('Telepon')->placeholder('–'),
                TextEntry::make('venue.name')->label('Venue'),
                TextEntry::make('court.name')->label('Lapangan'),
                TextEntry::make('starts_at')->label('Mulai')->dateTime('d M Y H:i'),
                TextEntry::make('ends_at')->label('Selesai')->dateTime('d M Y H:i'),
                TextEntry::make('hours')->label('Durasi')->suffix(' jam'),
                TextEntry::make('notes')->label('Catatan')->placeholder('–')->columnSpanFull(),
            ]),
            Section::make('Pembayaran')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state) => rupiah($state)),
                TextEntry::make('discount')->label('Diskon')->formatStateUsing(fn ($state) => rupiah($state)),
                TextEntry::make('total')->label('Total')->formatStateUsing(fn ($state) => rupiah($state))->weight('bold'),
                TextEntry::make('paid_amount')->label('Sudah dibayar')->formatStateUsing(fn ($state) => rupiah($state)),
                TextEntry::make('balance_due')->label('Sisa')->formatStateUsing(fn ($state) => rupiah($state)),
                TextEntry::make('payment_method')->label('Metode')->placeholder('–'),
                TextEntry::make('platform_fee')->label('Biaya platform')->formatStateUsing(fn ($state) => rupiah($state)),
                TextEntry::make('paid_at')->label('Dibayar pada')->dateTime('d M Y H:i')->placeholder('–'),
                TextEntry::make('cancel_reason')->label('Alasan batal')->placeholder('–'),
            ]),
        ]);
    }
}
