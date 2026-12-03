<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        // Akun yang dibuat admin dianggap sudah terverifikasi.
        $this->record->forceFill(['email_verified_at' => now()])->save();
    }
}
