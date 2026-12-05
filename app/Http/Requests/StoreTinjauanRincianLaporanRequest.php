<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTinjauanRincianLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('kalab') ?? false;
    }

    public function rules(): array
    {
        return [
            'tinjauan_kalab' => ['required', Rule::in(['Disetujui', 'Perlu Cek'])],
        ];
    }
}
