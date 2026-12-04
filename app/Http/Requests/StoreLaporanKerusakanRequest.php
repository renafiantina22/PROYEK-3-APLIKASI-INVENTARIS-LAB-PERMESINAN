<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanKerusakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('plp_teknisi') ?? false;
    }

    public function rules(): array
    {
        return [
            'unit_alat_id' => [
                'required_without:bahan_habis_pakai_id',
                Rule::prohibitedIf(fn (): bool => filled($this->input('bahan_habis_pakai_id'))),
                'nullable',
                'integer',
                'exists:unit_alat,id',
            ],
            'bahan_habis_pakai_id' => [
                'required_without:unit_alat_id',
                Rule::prohibitedIf(fn (): bool => filled($this->input('unit_alat_id'))),
                'nullable',
                'integer',
                'exists:bahan_habis_pakai,id',
            ],
            'bagian_rusak' => ['required', 'array', 'min:1'],
            'bagian_rusak.*' => [
                'required',
                'string',
                Rule::in([
                    'Mekanik / bergerak',
                    'Kelistrikan',
                    'Ketelitian alat ukur',
                    'Komponen aus / patah',
                    'Tampilan / bodi',
                    'Lainnya',
                ]),
            ],
            'bagian_rusak_lainnya' => ['nullable', 'string', 'max:100'],
            'penyebab' => [
                'required',
                Rule::in(['Pemakaian normal', 'Kesalahan penggunaan', 'Usia / aus', 'Lainnya']),
            ],
            'tingkat_kerusakan' => ['required', 'string', 'max:255'],
            'ditemukan_saat' => [
                'required',
                Rule::in(['Pengembalian', 'Pemakaian', 'Perawatan', 'Stock opname']),
            ],
            'deskripsi_kerusakan' => ['required', 'string', 'max:5000'],
            'tindak_lanjut' => [
                'required',
                Rule::in(['Ajukan perbaikan', 'Ajukan penghapusan']),
            ],
            'foto_kerusakan' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}
