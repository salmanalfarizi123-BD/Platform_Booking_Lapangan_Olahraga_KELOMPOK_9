<?php

namespace App\Filament\Mitra\Resources\VenueResource\Pages;

use App\Filament\Mitra\Resources\VenueResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVenues extends ListRecords
{
    protected static string $resource = VenueResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah venue')];
    }
}
