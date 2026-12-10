<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'peminjaman_id',
    'pilihan_paket_id',
    'tipe_item',
    'jenis_alat_id',
    'unit_alat_id',
    'bahan_habis_pakai_id',
    'jumlah',
    'catatan',
])]
class RincianPeminjaman extends Model
{
    protected $table = 'rincian_peminjaman';

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function pilihanPaket(): BelongsTo
    {
        return $this->belongsTo(PilihanPaket::class, 'pilihan_paket_id');
    }

    public function jenisAlat(): BelongsTo
    {
        return $this->belongsTo(JenisAlat::class, 'jenis_alat_id');
    }

    public function unitAlat(): BelongsTo
    {
        return $this->belongsTo(UnitAlat::class, 'unit_alat_id');
    }

    public function bahanHabisPakai(): BelongsTo
    {
        return $this->belongsTo(BahanHabisPakai::class, 'bahan_habis_pakai_id');
    }
}
