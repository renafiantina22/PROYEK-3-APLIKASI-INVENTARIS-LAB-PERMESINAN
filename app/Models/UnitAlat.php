<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_inventaris', 'merek', 'jenis_alat_id', 'area_id', 'lemari_id', 'rak_id', 'kondisi', 'status', 'catatan'])]
class UnitAlat extends Model
{
    protected $table = 'unit_alat';

    public function jenisAlat(): BelongsTo
    {
        return $this->belongsTo(JenisAlat::class, 'jenis_alat_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(AreaPenyimpanan::class, 'area_id');
    }

    public function lemari(): BelongsTo
    {
        return $this->belongsTo(LemariPenyimpanan::class, 'lemari_id');
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(RakPenyimpanan::class, 'rak_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatAlat::class, 'unit_alat_id')->latest('tanggal_kejadian')->latest('id');
    }

    public function lokasiLabel(): string
    {
        $parts = array_filter([
            $this->area?->nama,
            $this->lemari?->nama,
            $this->rak?->nama,
        ]);

        return implode(' › ', $parts);
    }

    public function jadwalPerawatan(): HasMany
    {
        return $this->hasMany(JadwalPerawatan::class, 'unit_alat_id');
    }
}
