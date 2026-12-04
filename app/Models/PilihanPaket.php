<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['peminjaman_id', 'paket_praktikum_id', 'jumlah_paket'])]
class PilihanPaket extends Model
{
    protected $table = 'pilihan_paket';

    protected function casts(): array
    {
        return [
            'jumlah_paket' => 'integer',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function paketPraktikum(): BelongsTo
    {
        return $this->belongsTo(PaketPraktikum::class, 'paket_praktikum_id');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianPeminjaman::class, 'pilihan_paket_id');
    }
}
