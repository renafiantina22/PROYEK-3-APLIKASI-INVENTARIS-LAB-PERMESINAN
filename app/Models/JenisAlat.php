<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'kategori', 'jenis_ukur', 'spesifikasi'])]
class JenisAlat extends Model
{
    protected $table = 'jenis_alat';

    public function unitAlat(): HasMany
    {
        return $this->hasMany(UnitAlat::class, 'jenis_alat_id');
    }

    public static function resolveOrCreateFromInput(array $validated): int
    {
        $selectedId = $validated['jenis_alat_id'] ?? null;
        if ($selectedId !== null && $selectedId !== '' && $selectedId !== '__new__') {
            return (int) $selectedId;
        }

        $nama = trim((string) ($validated['nama_jenis_baru'] ?? ''));
        $existing = self::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first();
        if ($existing) {
            return $existing->id;
        }

        $jenis = self::create([
            'nama' => $nama,
            'kategori' => $validated['kategori'] ?? 'Alat kecil',
            'jenis_ukur' => $validated['jenis_ukur'] ?? 'Alat ukur',
            'spesifikasi' => ($validated['spesifikasi'] ?? '') !== '' ? $validated['spesifikasi'] : null,
        ]);

        return $jenis->id;
    }
}
