<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class StoreLaporanInventarisRequest extends FormRequest
{
    private const LAPORAN_OPTIONS = [
        'Inventaris seluruh alat dan bahan laboratorium',
        'Inventaris dan kondisi alat',
        'Alat rusak, perbaikan, dan peminjaman',
        'Stok bahan dan barang habis pakai',
    ];

    private const KATEGORI_PERIODE_OPTIONS = [
        'Bulanan',
        'Triwulan',
        'Semester',
        'Tahunan',
    ];

    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'nomor_dokumen' => ['prohibited'],
            'isi_laporan' => ['required', Rule::in(self::LAPORAN_OPTIONS)],
            'kategori_periode' => ['required', Rule::in(self::KATEGORI_PERIODE_OPTIONS)],
            'periode' => ['required', 'string', 'max:100'],
            'catatan_pengantar' => ['nullable', 'string', 'max:5000'],
            'rincian_laporan' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $kategori = $this->input('kategori_periode');
            $periode = trim((string) $this->input('periode', ''));

            if (! in_array($kategori, self::KATEGORI_PERIODE_OPTIONS, true) || $periode === '') {
                return;
            }

            $formatValid = match ($kategori) {
                'Bulanan' => preg_match(
                    '/^(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+\d{4}$/u',
                    $periode
                ) === 1,
                'Triwulan' => preg_match('/^Triwulan (I|II|III|IV) \d{4} \([^)]+\)$/u', $periode) === 1,
                'Semester' => preg_match('/^Semester (Ganjil|Genap) \d{4}\/\d{4}$/u', $periode) === 1,
                'Tahunan' => preg_match('/^Tahunan \d{4}$/u', $periode) === 1,
                default => false,
            };

            if (! $formatValid) {
                $validator->errors()->add(
                    'periode',
                    'Format periode tidak sesuai dengan kategori periode yang dipilih.'
                );
            }
        });
    }
}
