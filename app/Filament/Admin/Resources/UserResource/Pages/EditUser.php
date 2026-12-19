<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use App\Helpers\AdminActivityLogger;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected array $accountDataBeforeSave = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['id_bank_sampah'] = $this->record->nasabah?->id_bank_sampah
            ?? $this->record->petugas?->id_bank_sampah;

        return $data;
    }

    protected function afterSave(): void
    {
        UserResource::syncProfile(
            $this->record,
            isset($this->data['id_bank_sampah']) ? (int) $this->data['id_bank_sampah'] : null
        );

        $dataBaru = AdminActivityLogger::accountData(
            $this->record,
            filled($this->data['password'] ?? null)
        );

        if ($this->accountDataBeforeSave !== $dataBaru) {
            AdminActivityLogger::log(
                'update',
                "Mengubah akun {$this->record->nama}",
                'pengguna',
                (int) $this->record->getKey(),
                $this->accountDataBeforeSave,
                $dataBaru
            );
        }
    }

    protected function beforeSave(): void
    {
        $this->accountDataBeforeSave = AdminActivityLogger::accountData($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
