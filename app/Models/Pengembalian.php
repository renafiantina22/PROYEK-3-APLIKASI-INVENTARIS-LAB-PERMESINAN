<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'peminjaman_id',
    'diterima_oleh',
    'waktu_kembali',
    'hasil',
    'catatan',
    'gambar',
])]
class Pengembalian extends Model
{
    use HasGambar;

    protected $table = 'pengembalian';

    protected function casts(): array
    {
        return [
            'waktu_kembali' => 'datetime',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(PlpTeknisi::class, 'diterima_oleh');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianPengembalian::class, 'pengembalian_id');
    }
}
