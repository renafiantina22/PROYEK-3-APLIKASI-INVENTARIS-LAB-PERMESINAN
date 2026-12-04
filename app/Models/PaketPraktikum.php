<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'keterangan', 'deskripsi', 'is_aktif'])]
class PaketPraktikum extends Model
{
    protected $table = 'paket_praktikum';

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function komponen(): HasMany
    {
        return $this->hasMany(KomponenPaket::class, 'paket_praktikum_id');
    }

    public function pilihanPaket(): HasMany
    {
        return $this->hasMany(PilihanPaket::class, 'paket_praktikum_id');
    }
}
