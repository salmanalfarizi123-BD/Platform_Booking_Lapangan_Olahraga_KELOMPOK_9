<?php

namespace App\Filament\Mitra\Resources\VenueResource\Pages;

use App\Enums\VenueStatus;
use App\Filament\Mitra\Resources\VenueResource;
use App\Models\ActivityLog;
use Filament\Resources\Pages\CreateRecord;

class CreateVenue extends CreateRecord
{
    protected static string $resource = VenueResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['owner_id'] = auth()->id();
        $data['status'] = VenueStatus::Pending;

        return $data;
    }

    protected function afterCreate(): void
    {
        ActivityLog::record('venue.created', $this->record, 'Venue baru diajukan: '.$this->record->name);
    }

    /** Setelah dibuat, langsung ke halaman kelola untuk menambah lapangan & foto. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
