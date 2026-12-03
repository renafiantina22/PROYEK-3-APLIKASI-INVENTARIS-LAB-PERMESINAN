<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'kategori', 'jenis_ukur', 'spesifikasi'])]
class JenisAlat extends Model
{
    protected $table = 'jenis_alat';

    public function unitAlat(): HasMany
    {
        return $this->hasMany(UnitAlat::class, 'jenis_alat_id');
    }
}
