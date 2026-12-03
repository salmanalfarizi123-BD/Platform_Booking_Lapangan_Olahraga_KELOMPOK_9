<?php

namespace App\Filament\Admin\Resources\FacilityResource\Pages;

use App\Filament\Admin\Resources\FacilityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFacilities extends ManageRecords
{
    protected static string $resource = FacilityResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
