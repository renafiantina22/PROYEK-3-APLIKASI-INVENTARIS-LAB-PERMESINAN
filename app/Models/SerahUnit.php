<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'peminjaman_id',
    'rincian_peminjaman_id',
    'unit_alat_id',
    'diserahkan_oleh',
    'waktu_serah',
    'kondisi_awal',
    'lengkap_awal',
    'bersih_awal',
    'catatan_awal',
])]
class SerahUnit extends Model
{
    protected $table = 'serah_unit';

    protected function casts(): array
    {
        return [
            'waktu_serah' => 'datetime',
            'lengkap_awal' => 'boolean',
            'bersih_awal' => 'boolean',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function rincianPeminjaman(): BelongsTo
    {
        return $this->belongsTo(RincianPeminjaman::class, 'rincian_peminjaman_id');
    }

    public function unitAlat(): BelongsTo
    {
        return $this->belongsTo(UnitAlat::class, 'unit_alat_id');
    }

    public function petugasSerah(): BelongsTo
    {
        return $this->belongsTo(PlpTeknisi::class, 'diserahkan_oleh');
    }

    public function rincianPengembalian(): HasOne
    {
        return $this->hasOne(RincianPengembalian::class, 'serah_unit_id');
    }
}
