<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'pengembalian_id',
    'serah_unit_id',
    'rincian_peminjaman_id',
    'jumlah_kembali',
    'kondisi_kembali',
    'lengkap',
    'bersih',
    'catatan',
])]
class RincianPengembalian extends Model
{
    protected $table = 'rincian_pengembalian';

    protected function casts(): array
    {
        return [
            'jumlah_kembali' => 'integer',
            'lengkap' => 'boolean',
            'bersih' => 'boolean',
        ];
    }

    public function pengembalian(): BelongsTo
    {
        return $this->belongsTo(Pengembalian::class, 'pengembalian_id');
    }

    public function serahUnit(): BelongsTo
    {
        return $this->belongsTo(SerahUnit::class, 'serah_unit_id');
    }

    public function rincianPeminjaman(): BelongsTo
    {
        return $this->belongsTo(RincianPeminjaman::class, 'rincian_peminjaman_id');
    }

    public function laporanKerusakan(): HasOne
    {
        return $this->hasOne(LaporanKerusakan::class, 'rincian_pengembalian_id');
    }
}
