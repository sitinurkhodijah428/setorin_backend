<?php

namespace App\Observers;

use App\Helpers\AdminActivityLogger;
use App\Models\User;

class UserObserver
{
    public function deleting(User $user): void
    {
        AdminActivityLogger::log(
            'delete',
            "Menghapus akun {$user->nama}",
            'pengguna',
            (int) $user->getKey(),
            AdminActivityLogger::accountData($user)
        );
    }
}
