<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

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
        self::findOrFail($areaId);

        if ($lemariId !== null) {
            $lemari = LemariPenyimpanan::findOrFail($lemariId);
            if ((int) $lemari->area_id !== $areaId) {
                throw ValidationException::withMessages([
                    'lemari_id' => 'Lemari yang dipilih tidak berada pada area penyimpanan tersebut.',
                ]);
            }
        }

        if ($rakId !== null) {
            $rak = RakPenyimpanan::with('lemari')->findOrFail($rakId);
            if ((int) $rak->lemari->area_id !== $areaId) {
                throw ValidationException::withMessages([
                    'rak_id' => 'Rak yang dipilih tidak berada pada area penyimpanan tersebut.',
                ]);
            }
            if ($lemariId !== null && (int) $rak->lemari_id !== $lemariId) {
                throw ValidationException::withMessages([
                    'rak_id' => 'Rak yang dipilih tidak berada pada lemari tersebut.',
                ]);
            }

            return [$rak->lemari->area_id, $rak->lemari_id, $rak->id];
        }

        if ($lemariId !== null) {
            return [$areaId, $lemariId, null];
        }

        return [$areaId, null, null];
    }
}
