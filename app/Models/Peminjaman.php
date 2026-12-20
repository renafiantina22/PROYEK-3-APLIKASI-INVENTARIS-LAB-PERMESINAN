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

    /**
     * Ringkasan singkat paket dan item peminjaman untuk tampilan tabel ringkas.
     */
    public function ringkasanIsi(): string
    {
        $parts = [];

        foreach ($this->pilihanPaket as $pilihan) {
            $namaPaket = $pilihan->paketPraktikum?->nama;
            if ($namaPaket) {
                $parts[] = $pilihan->jumlah_paket > 1
                    ? $namaPaket . ' ×' . $pilihan->jumlah_paket
                    : $namaPaket;
            }
        }

        $standaloneRincian = $this->pilihanPaket->isEmpty()
            ? $this->rincian
            : $this->rincian->whereNull('pilihan_paket_id');

        foreach ($standaloneRincian as $item) {
            $nama = $item->jenisAlat?->nama
                ?? $item->unitAlat?->jenisAlat?->nama
                ?? $item->bahanHabisPakai?->nama;

            if ($nama) {
                $parts[] = $item->jumlah > 1 ? $nama . ' ×' . $item->jumlah : $nama;
            }
        }

        if ($parts === []) {
            return $this->rincian->isNotEmpty()
                ? $this->rincian->count() . ' item'
                : ($this->kode_peminjaman ?: '-');
        }

        if (count($parts) > 3) {
            return implode(', ', array_slice($parts, 0, 3)) . ' +' . (count($parts) - 3) . ' lainnya';
        }

        return implode(', ', $parts);
    }
}
