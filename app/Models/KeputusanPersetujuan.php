<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kalab_id',
    'laporan_id',
    'laporan_kerusakan_id',
    'keputusan',
    'waktu',
    'catatan_revisi',
])]
class KeputusanPersetujuan extends Model
{
    protected $table = 'keputusan_persetujuan';

    protected $primaryKey = 'id_keputusan';

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function kalab(): BelongsTo
    {
        return $this->belongsTo(Kalab::class, 'kalab_id');
    }

    public function laporanInventaris(): BelongsTo
    {
        return $this->belongsTo(LaporanInventaris::class, 'laporan_id', 'id_laporan');
    }

    public function laporanKerusakan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_kerusakan_id', 'id_kerusakan');
    }
}
