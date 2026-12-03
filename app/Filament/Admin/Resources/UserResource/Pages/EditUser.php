<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Admin tidak boleh menonaktifkan atau menurunkan perannya sendiri.
        if ($this->record->id === auth()->id()) {
            $data['is_active'] = true;
            $data['role'] = $this->record->role->value;
        }

        return $data;
    }
}
