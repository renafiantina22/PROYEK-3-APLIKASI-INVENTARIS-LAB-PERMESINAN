<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kode', 'nama', 'merek', 'spesifikasi', 'satuan', 'sifat', 'stok', 'min_stok', 'area_id', 'lemari_id', 'rak_id', 'status'])]
class BahanHabisPakai extends Model
{
    protected $table = 'bahan_habis_pakai';

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'min_stok' => 'integer',
        ];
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

    public function hitungStatus(): string
    {
        if ($this->stok <= 0) {
            return 'Habis';
        }

        if ($this->stok <= $this->min_stok) {
            return 'Stok menipis';
        }

        return 'Tersedia';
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
}
