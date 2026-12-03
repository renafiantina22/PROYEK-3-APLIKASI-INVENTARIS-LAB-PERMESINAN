<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['lemari_id', 'kode', 'nama', 'keterangan'])]
class RakPenyimpanan extends Model
{
    protected $table = 'rak_penyimpanan';

    public function lemari(): BelongsTo
    {
        return $this->belongsTo(LemariPenyimpanan::class, 'lemari_id');
    }

    public function unitAlat(): HasMany
    {
        return $this->hasMany(UnitAlat::class, 'rak_id');
    }

    public function bahanHabisPakai(): HasMany
    {
        return $this->hasMany(BahanHabisPakai::class, 'rak_id');
    }

    public function label(): string
    {
        $parts = array_filter(
            [$this->lemari?->area?->nama, $this->lemari?->nama, $this->nama],
            fn (?string $part) => $part !== null && $part !== '' && $part !== '-'
        );

        return implode(' › ', $parts);
    }
}
