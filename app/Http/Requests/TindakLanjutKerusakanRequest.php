<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TindakLanjutKerusakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'tindak_lanjut' => [
                'required',
                Rule::in(['Ajukan perbaikan', 'Ajukan penghapusan']),
            ],
            'catatan_pemeriksaan' => ['required', 'string', 'max:5000'],
            'foto_tindak_lanjut' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}
