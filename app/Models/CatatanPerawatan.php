<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanPerawatan extends Model
{
    use HasGambar;

    protected $table = 'catatan_perawatan';

    protected $primaryKey = 'id_catatan';

    protected $fillable = [
        'unit_alat_id',
        'tanggal_jam',
        'jenis_perawatan',
        'checklist_kerja',
        'komponen_diganti',
        'perawatan_berikutnya',
        'kondisi_setelah',
        'catatan',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jam' => 'datetime',
            'perawatan_berikutnya' => 'date',
        ];
    }

    public function unitAlat(): BelongsTo
    {
        return $this->belongsTo(UnitAlat::class, 'unit_alat_id', 'id');
    }
}
