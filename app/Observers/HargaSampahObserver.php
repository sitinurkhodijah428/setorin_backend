<?php

namespace App\Observers;

use App\Helpers\AdminActivityLogger;
use App\Models\HargaSampah;

class HargaSampahObserver
{
    public function created(HargaSampah $harga): void
    {
        AdminActivityLogger::log(
            'create',
            "Menambahkan harga sampah {$harga->jenis_sampah}",
            'harga_sampah',
            (int) $harga->getKey(),
            null,
            $this->snapshot($harga)
        );
    }

    public function updated(HargaSampah $harga): void
    {
        $fields = ['id_bank_sampah', 'jenis_sampah', 'harga_per_kg', 'status'];
        $old = [];
        $new = [];

        foreach ($fields as $field) {
            if ($harga->wasChanged($field)) {
                $old[$field] = $harga->getOriginal($field);
                $new[$field] = $harga->getAttribute($field);
            }
        }

        if ($new === []) {
            return;
        }

        AdminActivityLogger::log(
            'update',
            "Mengubah harga sampah {$harga->jenis_sampah}",
            'harga_sampah',
            (int) $harga->getKey(),
            $old,
            $new
        );
    }

    public function deleted(HargaSampah $harga): void
    {
        AdminActivityLogger::log(
            'delete',
            "Menghapus harga sampah {$harga->jenis_sampah}",
            'harga_sampah',
            (int) $harga->getKey(),
            $this->snapshot($harga)
        );
    }

    private function snapshot(HargaSampah $harga): array
    {
        return [
            'id_bank_sampah' => $harga->id_bank_sampah,
            'jenis_sampah' => $harga->jenis_sampah,
            'harga_per_kg' => $harga->harga_per_kg,
            'status' => $harga->status,
        ];
    }
}
