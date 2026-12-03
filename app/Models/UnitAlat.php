<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_inventaris', 'merek', 'jenis_alat_id', 'rak_id', 'kondisi', 'status', 'catatan'])]
class UnitAlat extends Model
{
    protected $table = 'unit_alat';

    public function jenisAlat(): BelongsTo
    {
        return $this->belongsTo(JenisAlat::class, 'jenis_alat_id');
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(RakPenyimpanan::class, 'rak_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatAlat::class, 'unit_alat_id')->latest('tanggal_kejadian')->latest('id');
    }
}
