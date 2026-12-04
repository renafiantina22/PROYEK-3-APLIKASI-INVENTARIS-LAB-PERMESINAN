<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
                'prohibited_with:bahan_habis_pakai_id',
                'nullable',
                'integer',
                'exists:unit_alat,id',
            ],
            'bahan_habis_pakai_id' => [
                'required_without:unit_alat_id',
                'prohibited_with:unit_alat_id',
                'nullable',
                'integer',
                'exists:bahan_habis_pakai,id',
            ],
            'nama_alat_unit' => ['required', 'string', 'max:255'],
            'bagian_rusak' => ['required', 'string', 'max:255'],
            'penyebab' => ['nullable', 'string'],
            'tingkat_kerusakan' => ['required', 'string', 'max:255'],
            'ditemukan_saat' => ['nullable', 'string', 'max:255'],
            'deskripsi_kerusakan' => ['required', 'string'],
            'foto_kerusakan' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}