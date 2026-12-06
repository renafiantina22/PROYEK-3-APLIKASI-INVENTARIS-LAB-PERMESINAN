<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanInventaris extends Model
{
    protected $table = 'laporan_inventaris';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'admin_id',
        'nomor_dokumen',
        'isi_laporan',
        'kategori_periode',
        'periode',
        'catatan_pengantar',
        'status_laporan',
        'keputusan_kalab',
        'status_kalab',
        'catatan_revisi',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function rincianLaporan(): HasMany
    {
        return $this->hasMany(RincianLaporan::class, 'laporan_id', 'id_laporan');
    }

    public function keputusanPersetujuan(): HasMany
    {
        return $this->hasMany(KeputusanPersetujuan::class, 'laporan_id', 'id_laporan');
    }
}
