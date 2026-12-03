<?php

namespace App\Filament\Mitra\Resources\BlockedSlotResource\Pages;

use App\Filament\Mitra\Resources\BlockedSlotResource;
use App\Models\ActivityLog;
use App\Models\BookingItem;
use App\Models\Court;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageBlockedSlots extends ManageRecords
{
    protected static string $resource = BlockedSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Blokir slot')
                ->before(function (CreateAction $action, array $data) {
                    $court = Court::with('venue')->find($data['court_id']);
                    if (! $court || $court->venue->owner_id !== auth()->id()) {
                        Notification::make()->danger()->title('Lapangan tidak valid')->send();
                        $action->halt();
                    }

                    $start = Carbon::parse($data['starts_at']);
                    $end = Carbon::parse($data['ends_at']);

                    $conflict = BookingItem::where('court_id', $court->id)
                        ->whereNotNull('active_slot')
                        ->where('slot_start', '<', $end)
                        ->where('slot_end', '>', $start)
                        ->exists();

                    if ($conflict) {
                        Notification::make()->danger()->title('Sudah ada booking pada rentang waktu ini')
                            ->body('Batalkan booking tersebut terlebih dahulu di menu Booking.')->send();
                        $action->halt();
                    }
                })
                ->after(fn ($record) => ActivityLog::record('block.created', $record, 'Blokir slot '.$record->court->name)),
        ];
    }
}
