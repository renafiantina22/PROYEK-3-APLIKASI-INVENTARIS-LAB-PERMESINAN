<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'kategori', 'jenis_ukur', 'spesifikasi', 'gambar'])]
class JenisAlat extends Model
{
    use HasGambar;

    protected $table = 'jenis_alat';

    public function unitAlat(): HasMany
    {
        return $this->hasMany(UnitAlat::class, 'jenis_alat_id');
    }

    public function komponenPaket(): HasMany
    {
        return $this->hasMany(KomponenPaket::class, 'jenis_alat_id');
    }

    public function rincianPeminjaman(): HasMany
    {
        return $this->hasMany(RincianPeminjaman::class, 'jenis_alat_id');
    }

    public static function resolveOrCreateFromInput(array $validated): int
    {
        $selectedId = $validated['jenis_alat_id'] ?? null;
        if ($selectedId !== null && $selectedId !== '' && $selectedId !== '__new__') {
            return (int) $selectedId;
        }

        $nama = trim((string) ($validated['nama_alat'] ?? $validated['nama_jenis_baru'] ?? ''));
        $kategori = (string) ($validated['kategori'] ?? 'Alat kecil');
        $spesifikasi = trim((string) ($validated['spesifikasi'] ?? ''));

        $existing = self::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->where('kategori', $kategori)
            ->whereRaw("LOWER(COALESCE(spesifikasi, '')) = ?", [mb_strtolower($spesifikasi)])
            ->first();

        if ($existing) {
            return $existing->id;
        }

        $jenisUkur = $validated['jenis_ukur'] ?? self::inferJenisUkur($nama, $kategori);

        $jenis = self::create([
            'nama' => $nama,
            'kategori' => $kategori,
            'jenis_ukur' => $jenisUkur,
            'spesifikasi' => $spesifikasi !== '' ? $spesifikasi : null,
            'gambar' => self::defaultGambarPath($jenisUkur, $kategori),
        ]);

        return $jenis->id;
    }

    public static function defaultGambarPath(?string $jenisUkur, ?string $kategori = null): string
    {
        if ($jenisUkur === 'Alat besar' || $kategori === 'Alat besar') {
            return 'images/dummy/mesin-besar.svg';
        }

        if ($jenisUkur === 'Alat ukur') {
            return 'images/dummy/alat-ukur.svg';
        }

        return 'images/dummy/perkakas-tangan.svg';
    }

    public static function matchingFromInput(array $validated): ?self
    {
        $nama = trim((string) ($validated['nama_alat'] ?? $validated['nama_jenis_baru'] ?? ''));
        $kategori = (string) ($validated['kategori'] ?? 'Alat kecil');
        $spesifikasi = trim((string) ($validated['spesifikasi'] ?? ''));

        return self::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->where('kategori', $kategori)
            ->whereRaw("LOWER(COALESCE(spesifikasi, '')) = ?", [mb_strtolower($spesifikasi)])
            ->first();
    }

    private static function inferJenisUkur(string $nama, string $kategori): string
    {
        if ($kategori === 'Alat besar') {
            return 'Alat besar';
        }

        $lower = mb_strtolower($nama);
        foreach (['ukur', 'sorong', 'mikrometer', 'dial', 'gauge', 'busur', 'tachometer', 'kaliper', 'caliper', 'meter'] as $kw) {
            if (str_contains($lower, $kw)) {
                return 'Alat ukur';
            }
        }

        return 'Alat tangan';
    }
}
