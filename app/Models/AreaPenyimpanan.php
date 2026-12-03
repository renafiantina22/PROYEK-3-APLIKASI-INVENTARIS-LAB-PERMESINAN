<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'keterangan'])]
class AreaPenyimpanan extends Model
{
    protected $table = 'area_penyimpanan';

    public function lemari(): HasMany
    {
        return $this->hasMany(LemariPenyimpanan::class, 'area_id');
    }

    public function unitAlat(): HasMany
    {
        return $this->hasMany(UnitAlat::class, 'area_id');
    }

    public function bahanHabisPakai(): HasMany
    {
        return $this->hasMany(BahanHabisPakai::class, 'area_id');
    }
}
