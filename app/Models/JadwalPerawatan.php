<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPerawatan extends Model
{
    protected $table = 'jadwal_perawatan';
    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'unit_alat_id',
        'jenis_perawatan',
        'periode',
        'tanggal_terakhir',
        'jadwal_berikutnya',
        'status_jadwal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terakhir' => 'date',
            'jadwal_berikutnya' => 'date',
        ];
    }

    public function unitAlat(): BelongsTo
    {
        return $this->belongsTo(UnitAlat::class, 'unit_alat_id', 'id');
    }
}
