<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatatanPerawatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('plp_teknisi') ?? false;
    }

    public function rules(): array
    {
        return [
            'jadwal_perawatan_id' => ['required', 'integer', 'exists:jadwal_perawatan,id_jadwal'],
            'tanggal_jam' => ['required', 'date'],
            'jenis_perawatan' => [
                'required',
                Rule::in(['Pembersihan', 'Pelumasan', 'Kalibrasi', 'Ganti komponen', 'Cek fungsi']),
            ],
            'checklist_kerja' => ['nullable', 'array'],
            'checklist_kerja.*' => ['string', 'max:255'],
            'komponen_diganti' => ['nullable', 'string', 'max:2000'],
            'perawatan_berikutnya' => ['nullable', 'date'],
            'kondisi_setelah' => ['required', Rule::in(['Baik', 'Perlu perbaikan'])],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
