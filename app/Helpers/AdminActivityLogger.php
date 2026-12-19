<?php

namespace App\Helpers;

use App\Models\AktivitasAdmin;
use App\Models\Nasabah;
use App\Models\Petugas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AdminActivityLogger
{
    /**
     * Catat aktivitas admin
     */
    public static function log(
        string $jenis,
        string $deskripsi,
        ?string $modul = null,
        ?int $dataId = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?User $actor = null
    ): void {
        $user = $actor ?? Auth::user() ?? request()->user();

        if (!$user || $user->role !== 'admin') {
            return;
        }

        AktivitasAdmin::log(
            $user->id,
            $jenis,
            $deskripsi,
            $modul,
            $dataId,
            $dataLama,
            $dataBaru
        );
    }

    public static function accountData(User $user, bool $passwordUpdated = false): array
    {
        $bankId = match ($user->role) {
            'nasabah' => Nasabah::where('id_pengguna', $user->id)->value('id_bank_sampah'),
            'petugas' => Petugas::where('id_pengguna', $user->id)->value('id_bank_sampah'),
            default => null,
        };

        return [
            'nama' => $user->nama,
            'email' => $user->email,
            'no_telepon' => $user->no_telepon,
            'alamat' => $user->alamat,
            'role' => $user->role,
            'status_akun' => $user->status_akun,
            'id_bank_sampah' => $bankId,
            'password_diperbarui' => $passwordUpdated,
        ];
    }

    /**
     * Catat aktivitas create
     */
    public static function create(string $modul, int $dataId, string $namaData): void
    {
        self::log('create', "Menambahkan data {$modul}: {$namaData}", $modul, $dataId);
    }

    /**
     * Catat aktivitas update
     */
    public static function update(string $modul, int $dataId, string $namaData): void
    {
        self::log('update', "Mengubah data {$modul}: {$namaData}", $modul, $dataId);
    }

    /**
     * Catat aktivitas delete
     */
    public static function delete(string $modul, int $dataId, string $namaData): void
    {
        self::log('delete', "Menghapus data {$modul}: {$namaData}", $modul, $dataId);
    }
}