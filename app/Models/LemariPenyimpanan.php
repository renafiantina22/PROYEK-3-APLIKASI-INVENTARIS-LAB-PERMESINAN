<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['area_id', 'kode', 'nama', 'keterangan'])]
class LemariPenyimpanan extends Model
{
    protected $table = 'lemari_penyimpanan';

    public function area(): BelongsTo
    {
        return $this->belongsTo(AreaPenyimpanan::class, 'area_id');
    }

    public function rak(): HasMany
    {
        return $this->hasMany(RakPenyimpanan::class, 'lemari_id');
    }
}
