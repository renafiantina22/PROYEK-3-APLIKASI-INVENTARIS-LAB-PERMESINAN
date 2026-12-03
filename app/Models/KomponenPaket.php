<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['paket_praktikum_id', 'tipe_item', 'jenis_alat_id', 'bahan_habis_pakai_id', 'jumlah', 'catatan'])]
class KomponenPaket extends Model
{
    protected $table = 'komponen_paket';

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function paketPraktikum(): BelongsTo
    {
        return $this->belongsTo(PaketPraktikum::class, 'paket_praktikum_id');
    }

    public function jenisAlat(): BelongsTo
    {
        return $this->belongsTo(JenisAlat::class, 'jenis_alat_id');
    }

    public function bahanHabisPakai(): BelongsTo
    {
        return $this->belongsTo(BahanHabisPakai::class, 'bahan_habis_pakai_id');
    }
}
