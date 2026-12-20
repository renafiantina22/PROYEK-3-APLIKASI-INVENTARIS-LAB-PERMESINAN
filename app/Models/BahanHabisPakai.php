<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'merek', 'spesifikasi', 'satuan', 'sifat', 'stok', 'min_stok', 'area_id', 'lemari_id', 'rak_id', 'status', 'gambar'])]
class BahanHabisPakai extends Model
{
    use HasGambar;

    protected $table = 'bahan_habis_pakai';

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'min_stok' => 'integer',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(AreaPenyimpanan::class, 'area_id');
    }

    public function lemari(): BelongsTo
    {
        return $this->belongsTo(LemariPenyimpanan::class, 'lemari_id');
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(RakPenyimpanan::class, 'rak_id');
    }

    public function hitungStatus(): string
    {
        if ($this->stok <= 0) {
            return 'Habis';
        }

        if ($this->stok <= $this->min_stok) {
            return 'Stok menipis';
        }

        return 'Tersedia';
    }

    public function lokasiLabel(): string
    {
        $parts = array_filter([
            $this->area?->nama,
            $this->lemari?->nama,
            $this->rak?->nama,
        ]);

        return implode(' › ', $parts);
    }

    public function adjustStock(string $mode, int $amount): void
    {
        $this->stok = $mode === 'keluar'
            ? max(0, $this->stok - $amount)
            : $this->stok + $amount;
        $this->status = $this->hitungStatus();
        $this->save();
    }

    public static function validationRules(?int $ignoreId = null): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('bahan_habis_pakai', 'kode')->ignore($ignoreId)],
            'nama' => ['required', 'string', 'max:120'],
            'merek' => ['nullable', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:500'],
            'satuan' => ['required', 'string', 'max:30'],
            'sifat' => ['required', Rule::in(['Sekali habis', 'Pakai ulang'])],
            'stok' => ['required', 'integer', 'min:0'],
            'min_stok' => ['required', 'integer', 'min:0'],
            'area_id' => ['required', 'exists:area_penyimpanan,id'],
            'lemari_id' => ['nullable', 'exists:lemari_penyimpanan,id'],
            'rak_id' => ['nullable', 'exists:rak_penyimpanan,id'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'bahan_habis_pakai_id');
    }

    public function rincianLaporan(): HasMany
    {
        return $this->hasMany(RincianLaporan::class, 'bahan_habis_pakai_id');
    }
}
