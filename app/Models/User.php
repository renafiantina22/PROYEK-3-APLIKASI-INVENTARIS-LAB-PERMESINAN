<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'tipe_akun',
    'email',
    'password',
    'peran_id',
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

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'user_id');
    }

    public function plpTeknisi(): HasOne
    {
        return $this->hasOne(PlpTeknisi::class, 'user_id');
    }

    public function kalab(): HasOne
    {
        return $this->hasOne(Kalab::class, 'user_id');
    }

    public function kajur(): HasOne
    {
        return $this->hasOne(Kajur::class, 'user_id');
    }

    public function peminjam(): HasOne
    {
        return $this->hasOne(Peminjam::class, 'user_id');
    }

    public function hasRole(string|array ...$roles): bool
    {
        $aliases = [
            'plp' => 'plp_teknisi',
        ];

        $flatRoles = [];
        foreach ($roles as $role) {
            if (is_array($role)) {
                foreach ($role as $item) {
                    $flatRoles[] = (string) $item;
                }
            } else {
                $flatRoles[] = $role;
            }
        }

        $normalized = array_map(
            fn (string $role) => $aliases[$role] ?? $role,
            $flatRoles
        );

        $kode = $this->tipe_akun ?? $this->peran?->kode;

        return $kode !== null && (
            in_array($kode, $flatRoles, true) || in_array($kode, $normalized, true)
        );
    }

    public function isAktif(): bool
    {
        return $this->status === 'Aktif';
    }

    public function roleLabel(): string
    {
        return $this->peran?->nama ?? match ($this->tipe_akun) {
            'admin' => 'Admin',
            'plp_teknisi' => 'PLP / Teknisi',
            'kalab' => 'Kalab',
            'kajur' => 'Kajur',
            'peminjam' => 'Peminjam',
            default => 'Staf Lab',
        };
    }
}
