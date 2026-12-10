<?php

namespace Database\Seeders;

use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\KomponenPaket;
use App\Models\PaketPraktikum;
use Illuminate\Database\Seeder;

class PaketPraktikumSeeder extends Seeder
{
    public function run(): void
    {
        $jenisByKode = JenisAlat::pluck('id', 'kode');
        $bahanByKode = BahanHabisPakai::pluck('id', 'kode');

        $packages = [
            [
                'kode' => 'PKG-001',
                'nama' => 'Paket Praktikum Mesin Bubut',
                'keterangan' => 'Alat dan bahan dasar praktik membubut',
                'deskripsi' => 'Perlengkapan standar praktikum pembubutan di Laboratorium Permesinan.',
                'komponen' => [
                    ['tipe' => 'alat', 'kode' => 'ALT-001', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-011', 'jumlah' => 2],
                    ['tipe' => 'alat', 'kode' => 'ALT-016', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-005', 'jumlah' => 1],
                    ['tipe' => 'bahan', 'kode' => 'BHN-001', 'jumlah' => 1],
                    ['tipe' => 'bahan', 'kode' => 'BHP-002', 'jumlah' => 1],
                    ['tipe' => 'bahan', 'kode' => 'BHP-006', 'jumlah' => 2],
                ],
            ],
            [
                'kode' => 'PKG-002',
                'nama' => 'Paket Praktikum Mesin Frais',
                'keterangan' => 'Alat dan bahan dasar praktik frais',
                'deskripsi' => 'Perlengkapan standar praktikum pemesinan frais beserta bahan benda kerja dan alat bantu penyetelan.',
                'komponen' => [
                    ['tipe' => 'alat', 'kode' => 'ALT-003', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-012', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-007', 'jumlah' => 1],
                    ['tipe' => 'bahan', 'kode' => 'BHN-004', 'jumlah' => 1],
                ],
            ],
            [
                'kode' => 'PKG-003',
                'nama' => 'Paket Pengukuran Presisi',
                'keterangan' => 'Alat ukur praktik metrologi',
                'deskripsi' => 'Rangkaian alat ukur presisi untuk praktikum metrologi dan pemeriksaan dimensi.',
                'komponen' => [
                    ['tipe' => 'alat', 'kode' => 'ALT-016', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-012', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-013', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-015', 'jumlah' => 1],
                ],
            ],
            [
                'kode' => 'PKG-004',
                'nama' => 'Paket Kerja Bangku & Penggerindaan',
                'keterangan' => 'Alat dan bahan kerja bangku serta finishing',
                'deskripsi' => 'Perlengkapan kerja bangku, bahan plat benda kerja, pengeboran ringan, dan penyelesaian permukaan.',
                'komponen' => [
                    ['tipe' => 'alat', 'kode' => 'ALT-008', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-009', 'jumlah' => 1],
                    ['tipe' => 'alat', 'kode' => 'ALT-010', 'jumlah' => 1],
                    ['tipe' => 'bahan', 'kode' => 'BHN-003', 'jumlah' => 1],
                    ['tipe' => 'bahan', 'kode' => 'BHP-003', 'jumlah' => 2],
                    ['tipe' => 'bahan', 'kode' => 'BHP-001', 'jumlah' => 3],
                ],
            ],
        ];

        foreach ($packages as $pkgData) {
            $paket = PaketPraktikum::updateOrCreate(
                ['kode' => $pkgData['kode']],
                [
                    'nama' => $pkgData['nama'],
                    'keterangan' => $pkgData['keterangan'],
                    'deskripsi' => $pkgData['deskripsi'],
                    'is_aktif' => true,
                    'gambar' => 'images/dummy/paket-praktikum.svg',
                ]
            );

            foreach ($pkgData['komponen'] as $item) {
                $jenisId = $item['tipe'] === 'alat' ? ($jenisByKode[$item['kode']] ?? null) : null;
                $bahanId = $item['tipe'] === 'bahan' ? ($bahanByKode[$item['kode']] ?? null) : null;

                if ($jenisId === null && $bahanId === null) {
                    continue;
                }

                KomponenPaket::updateOrCreate(
                    [
                        'paket_praktikum_id' => $paket->id,
                        'tipe_item' => $item['tipe'],
                        'jenis_alat_id' => $jenisId,
                        'bahan_habis_pakai_id' => $bahanId,
                    ],
                    [
                        'jumlah' => $item['jumlah'],
                    ]
                );
            }
        }
    }
}
