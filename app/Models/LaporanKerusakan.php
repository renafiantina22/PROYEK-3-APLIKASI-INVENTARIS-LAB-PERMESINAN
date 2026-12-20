<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKerusakan extends Model
{
    use HasGambar;

    /**
     * Status laporan kerusakan yang tidak memblokir pelaporan ulang pada unit yang sama.
     *
     * @var list<string>
     */
    public const STATUS_TIDAK_MEMBLOKIR = [
        'Selesai',
        'Diperbaiki',
        'Ditolak Kalab',
    ];

    protected $table = 'laporan_kerusakan';

    protected $primaryKey = 'id_kerusakan';

    protected $guarded = ['id_kerusakan'];

    public static function laporanMemblokirUntukUnit(int $unitAlatId, ?int $ignoreKerusakanId = null): ?self
    {
        return self::query()
            ->where('unit_alat_id', $unitAlatId)
            ->whereNotIn('status', self::STATUS_TIDAK_MEMBLOKIR)
            ->when(
                $ignoreKerusakanId !== null,
                static fn ($query) => $query->where('id_kerusakan', '!=', $ignoreKerusakanId)
            )
            ->latest('id_kerusakan')
            ->first();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_kalab' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function unitAlat(): BelongsTo
    {
        return $this->belongsTo(UnitAlat::class, 'unit_alat_id');
    }

    public function bahanHabisPakai(): BelongsTo
    {
        return $this->belongsTo(BahanHabisPakai::class, 'bahan_habis_pakai_id');
    }

    public function plpTeknisi(): BelongsTo
    {
        return $this->belongsTo(PlpTeknisi::class, 'plp_teknisi_id');
    }

    public function rincianPengembalian(): BelongsTo
    {
        return $this->belongsTo(RincianPengembalian::class, 'rincian_pengembalian_id');
    }

    public function keputusanPersetujuan(): HasMany
    {
        return $this->hasMany(KeputusanPersetujuan::class, 'laporan_kerusakan_id', 'id_kerusakan');
    }
}
