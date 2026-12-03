<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'kode_identitas',
    'email',
    'password',
    'peran_id',
    'keterangan_unit',
    'status',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(PeranPengguna::class, 'peran_id');
    }

    public function hasRole(string ...$roles): bool
    {
        $kode = $this->peran?->kode;

        return $kode !== null && in_array($kode, $roles, true);
    }

    public function isAktif(): bool
    {
        return $this->status === 'Aktif';
    }
}
