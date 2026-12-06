<?php

namespace App\Models;

use App\Models\Concerns\HasGambar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

#[Fillable(['kode_inventaris', 'merek', 'jenis_alat_id', 'area_id', 'lemari_id', 'rak_id', 'kondisi', 'status', 'catatan', 'gambar'])]
class UnitAlat extends Model
{
    use HasGambar;

    protected $table = 'unit_alat';

    public function jenisAlat(): BelongsTo
    {
        return $this->belongsTo(JenisAlat::class, 'jenis_alat_id');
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

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatAlat::class, 'unit_alat_id')->latest('tanggal_kejadian')->latest('id');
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

    public function jadwalPerawatan(): HasMany
    {
        return $this->hasMany(JadwalPerawatan::class, 'unit_alat_id');
    }

    public function catatanPerawatan(): HasMany
    {
        return $this->hasMany(CatatanPerawatan::class, 'unit_alat_id')->latest('tanggal_jam');
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'unit_alat_id');
    }

    public static function createWithHistory(array $attributes, ?int $userId): self
    {
        $unit = self::create($attributes);
        $unit->load(['area', 'lemari', 'rak']);
        $unit->recordHistory($userId, 'Penambahan Unit', 'Unit ditambahkan di ' . $unit->lokasiLabel());

        return $unit;
    }

    public function recordHistory(?int $userId, string $jenisKejadian, string $kejadian): RiwayatAlat
    {
        return RiwayatAlat::create([
            'unit_alat_id' => $this->id,
            'user_id' => $userId,
            'tanggal_kejadian' => now()->toDateString(),
            'jenis_kejadian' => $jenisKejadian,
            'kejadian' => $kejadian,
        ]);
    }

    public static function creationRules(): array
    {
        return self::unitValidationRules(null, false);
    }

    public static function updateRules(int $ignoreId): array
    {
        return self::unitValidationRules($ignoreId, true);
    }

    private static function unitValidationRules(?int $ignoreId = null, bool $requireKondisi = true): array
    {
        $uniqueKode = $ignoreId !== null
            ? Rule::unique('unit_alat', 'kode_inventaris')->ignore($ignoreId)
            : 'unique:unit_alat,kode_inventaris';

        $needsNewJenis = Rule::requiredIf(
            fn (): bool => in_array(request()->input('jenis_alat_id'), [null, '', '__new__'], true)
        );

        return [
            'kode_inventaris' => ['required', 'string', 'max:30', $uniqueKode],
            'jenis_alat_id' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '' || $value === '__new__') {
                        return;
                    }
                    if (! ctype_digit((string) $value) || ! JenisAlat::whereKey((int) $value)->exists()) {
                        $fail('Jenis alat yang dipilih tidak valid.');
                    }
                },
            ],
            'nama_alat' => [$needsNewJenis, 'nullable', 'string', 'max:120'],
            'merek' => ['nullable', 'string', 'max:100'],
            'kategori' => [$needsNewJenis, 'nullable', Rule::in(['Alat besar', 'Alat kecil'])],
            'spesifikasi' => [$needsNewJenis, 'nullable', 'string', 'max:1000'],
            'area_id' => ['required', 'exists:area_penyimpanan,id'],
            'lemari_id' => ['nullable', 'exists:lemari_penyimpanan,id'],
            'rak_id' => ['nullable', 'exists:rak_penyimpanan,id'],
            'kondisi' => [$requireKondisi ? 'required' : 'nullable', Rule::in(['Baik', 'Rusak'])],
            'status' => ['nullable', Rule::in(['Tersedia', 'Dipinjam', 'Tidak tersedia'])],
            'catatan' => ['nullable', 'string', 'max:500'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
