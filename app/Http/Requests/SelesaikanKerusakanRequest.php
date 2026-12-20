<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SelesaikanKerusakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan_penyelesaian' => ['required', 'string', 'max:5000'],
            'foto_penyelesaian' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_penyelesaian.required' => 'Catatan penyelesaian wajib diisi.',
            'catatan_penyelesaian.max' => 'Catatan penyelesaian maksimal 5000 karakter.',
            'foto_penyelesaian.uploaded' => 'Foto bukti penyelesaian gagal diunggah. Pastikan ukuran file tidak melebihi 5 MB.',
            'foto_penyelesaian.image' => 'Foto bukti penyelesaian harus berupa file gambar.',
            'foto_penyelesaian.mimes' => 'Format foto bukti penyelesaian harus JPG, JPEG, PNG, atau WebP.',
            'foto_penyelesaian.max' => 'Ukuran foto bukti penyelesaian maksimal 5 MB.',
        ];
    }
}
