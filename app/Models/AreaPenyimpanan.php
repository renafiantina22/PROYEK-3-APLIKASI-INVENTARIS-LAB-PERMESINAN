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

    public static function resolveHierarchy(int $areaId, ?int $lemariId = null, ?int $rakId = null): array
    {
        if ($rakId !== null) {
            $rak = RakPenyimpanan::with('lemari')->findOrFail($rakId);

            return [$rak->lemari->area_id, $rak->lemari_id, $rak->id];
        }

        if ($lemariId !== null) {
            $lemari = LemariPenyimpanan::findOrFail($lemariId);

            return [$lemari->area_id, $lemari->id, null];
        }

        self::findOrFail($areaId);

        return [$areaId, null, null];
    }
}
