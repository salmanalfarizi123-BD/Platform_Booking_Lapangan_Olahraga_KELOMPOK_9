<?php

namespace App\Filament\Mitra\Resources\VenueResource\Pages;

use App\Enums\BookingStatus;
use App\Enums\VenueStatus;
use App\Filament\Mitra\Resources\VenueResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditVenue extends EditRecord
{
    protected static string $resource = VenueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->before(function (DeleteAction $action) {
                $hasUpcoming = $this->record->bookings()
                    ->whereIn('status', [BookingStatus::PendingPayment->value, BookingStatus::Paid->value])
                    ->where('ends_at', '>', now())->exists();

                if ($hasUpcoming) {
                    Notification::make()->danger()->title('Venue masih memiliki booking aktif')->body('Batalkan atau selesaikan booking terlebih dahulu.')->send();
                    $action->halt();
                }
            }),
        ];
    }

    /** Venue yang ditolak otomatis diajukan ulang setelah diperbaiki. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->status === VenueStatus::Rejected) {
            $data['status'] = VenueStatus::Pending;
            $data['rejection_note'] = null;
        }

        return $data;
    }
}
