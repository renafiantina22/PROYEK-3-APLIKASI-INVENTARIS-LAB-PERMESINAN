<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'kode_peminjaman',
    'peminjam_id',
    'user_id',
    'nama_peminjam',
    'nim_nip',
    'kelas_prodi',
    'nama_kelompok',
    'jumlah_anggota',
    'dosen_pengampu',
    'mata_kuliah',
    'jenis_peminjaman',
    'tanggal_pinjam',
    'waktu_mulai',
    'tanggal_rencana_kembali',
    'waktu_rencana_kembali',
    'sesi',
    'tujuan_lokasi',
    'penanggung_jawab',
    'laboratorium_peminjam',
    'info_surat',
    'jaminan',
    'catatan',
    'status',
    'alasan_tolak',
    'diverifikasi_oleh',
    'diverifikasi_pada',
    'gambar_serah',
])]
class Peminjaman extends Model
{
    use HasGambar;

    protected $table = 'peminjaman';

    protected function casts(): array
    {
        return [
            'jumlah_anggota' => 'integer',
            'tanggal_pinjam' => 'date',
            'tanggal_rencana_kembali' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(Peminjam::class, 'peminjam_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(PlpTeknisi::class, 'diverifikasi_oleh');
    }

    public function pilihanPaket(): HasMany
    {
        return $this->hasMany(PilihanPaket::class, 'peminjaman_id');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianPeminjaman::class, 'peminjaman_id');
    }

    public function serahUnit(): HasMany
    {
        return $this->hasMany(SerahUnit::class, 'peminjaman_id');
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'peminjaman_id');
    }

    public function gambarSerahUrl(): ?string
    {
        if (! $this->gambar_serah) {
            return null;
        }

        return asset($this->gambar_serah);
    }
}
