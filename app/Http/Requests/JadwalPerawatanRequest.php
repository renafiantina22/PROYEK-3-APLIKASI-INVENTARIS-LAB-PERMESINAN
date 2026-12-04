<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class JadwalPerawatanRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [
            'unit_alat_id' => ['required', 'integer', 'exists:unit_alat,id'],
            'jenis_perawatan' => ['required', 'string', 'max:255'],
            'periode' => ['required', 'string', 'max:255'],
            'tanggal_terakhir' => ['nullable', 'date'],
            'jadwal_berikutnya' => ['required', 'date', 'after_or_equal:tanggal_terakhir'],
            'status_jadwal' => ['required', 'string', 'max:255'],
        ];
    }
}
