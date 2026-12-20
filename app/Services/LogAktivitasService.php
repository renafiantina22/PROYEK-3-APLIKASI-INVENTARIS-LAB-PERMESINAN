<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\User;

class LogAktivitasService
{
    public function catat(?User $user, string $aksi): LogAktivitas
    {
        $labelPengguna = $user === null
            ? 'Sistem'
            : trim(($user->username ? $user->username . ' (' : '') . $user->name . ($user->username ? ')' : ''));
        $labelPengguna = mb_substr($labelPengguna, 0, 255);

        return LogAktivitas::create([
            'waktu' => now(),
            'user_label' => $labelPengguna,
            'aksi' => trim($aksi),
        ]);
    }
}
