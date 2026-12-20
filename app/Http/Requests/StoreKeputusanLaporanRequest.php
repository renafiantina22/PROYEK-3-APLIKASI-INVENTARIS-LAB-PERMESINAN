<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKeputusanLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('kalab') ?? false;
    }

    public function rules(): array
    {
        return [
            'keputusan' => ['required', Rule::in(['Disetujui', 'Perlu Revisi'])],
            'catatan_revisi' => [
                Rule::requiredIf($this->input('keputusan') === 'Perlu Revisi'),
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}
