<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RincianLaporan extends Model
{
    protected $table = 'rincian_laporan';

    protected $primaryKey = 'id_rincian_lap';

    protected $fillable = [
        'laporan_id',
        'bahan_habis_pakai_id',
        'nama_item_salinan',
        'kategori_salinan',
        'spesifikasi_salinan',
        'lokasi_salinan',
        'kondisi_stok_salinan',
        'status_salinan',
        'tinjauan_kalab',
    ];

    public function laporanInventaris(): BelongsTo
    {
        return $this->belongsTo(LaporanInventaris::class, 'laporan_id', 'id_laporan');
    }

    public function bahanHabisPakai(): BelongsTo
    {
        return $this->belongsTo(BahanHabisPakai::class, 'bahan_habis_pakai_id');
    }
}
