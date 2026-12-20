<?php

namespace App\Http\Requests;

use App\Models\LaporanKerusakan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanKerusakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('plp_teknisi') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $laporanRoute = $this->route('laporanKerusakan');
        $ignoreKerusakanId = $laporanRoute instanceof LaporanKerusakan
            ? (int) $laporanRoute->getKey()
            : (is_numeric($laporanRoute) ? (int) $laporanRoute : null);

        return [
            'unit_alat_id' => [
                'required_without:bahan_habis_pakai_id',
                Rule::prohibitedIf(fn (): bool => filled($this->input('bahan_habis_pakai_id'))),
                'nullable',
                'integer',
                'exists:unit_alat,id',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreKerusakanId): void {
                    if (! filled($value) || ! is_numeric($value)) {
                        return;
                    }

                    $laporanMemblokir = LaporanKerusakan::laporanMemblokirUntukUnit((int) $value, $ignoreKerusakanId);

                    if (! $laporanMemblokir) {
                        return;
                    }

                    if ($laporanMemblokir->status === 'Dihapuskan') {
                        $fail('Unit alat ini sudah dihapuskan dari inventaris dan tidak dapat dilaporkan lagi.');

                        return;
                    }

                    $fail('Unit alat ini masih memiliki laporan kerusakan aktif (' . $laporanMemblokir->status . ') yang belum diselesaikan.');
                },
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
            'unit_alat_id.required_without' => 'Pilih unit alat yang akan dilaporkan.',
            'bagian_rusak.required' => 'Pilih minimal satu bagian yang rusak.',
            'deskripsi_kerusakan.required' => 'Deskripsi kerusakan wajib diisi.',
            'foto_kerusakan.uploaded' => 'Foto kerusakan gagal diunggah. Pastikan ukuran file tidak melebihi 5 MB.',
            'foto_kerusakan.image' => 'Foto kerusakan harus berupa file gambar.',
            'foto_kerusakan.mimes' => 'Format foto kerusakan harus JPG, JPEG, PNG, atau WebP.',
            'foto_kerusakan.max' => 'Ukuran foto kerusakan maksimal 5 MB.',
        ];
    }
}
