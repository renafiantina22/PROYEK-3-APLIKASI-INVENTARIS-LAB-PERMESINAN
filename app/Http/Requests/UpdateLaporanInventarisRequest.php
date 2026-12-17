<?php

namespace App\Http\Requests;

class UpdateLaporanInventarisRequest extends StoreLaporanInventarisRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'perbarui_snapshot' => ['nullable', 'boolean'],
        ]);
    }
}
