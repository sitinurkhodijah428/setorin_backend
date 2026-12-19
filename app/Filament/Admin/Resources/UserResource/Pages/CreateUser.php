<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use App\Helpers\AdminActivityLogger;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        UserResource::syncProfile(
            $this->record,
            isset($this->data['id_bank_sampah']) ? (int) $this->data['id_bank_sampah'] : null
        );

        AdminActivityLogger::log(
            'create',
            "Menambahkan akun {$this->record->nama}",
            'pengguna',
            (int) $this->record->getKey(),
            null,
            AdminActivityLogger::accountData($this->record)
        );
    }
}
