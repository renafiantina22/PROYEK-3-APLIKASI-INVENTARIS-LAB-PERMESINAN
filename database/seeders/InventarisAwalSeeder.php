<?php

namespace Database\Seeders;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\LemariPenyimpanan;
use App\Models\RakPenyimpanan;
use App\Models\UnitAlat;
use Illuminate\Database\Seeder;

class InventarisAwalSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [];
        foreach ([
            ['kode' => 'AREA-BUBUT', 'nama' => 'Area Bubut', 'keterangan' => 'Zona mesin bubut dan bahan bubut'],
            ['kode' => 'AREA-FRAIS', 'nama' => 'Area Frais', 'keterangan' => 'Zona mesin frais dan benda kerja'],
            ['kode' => 'AREA-UKUR', 'nama' => 'Area Alat Ukur', 'keterangan' => 'Zona penyimpanan alat ukur presisi'],
            ['kode' => 'AREA-BANGKU', 'nama' => 'Area Kerja Bangku', 'keterangan' => 'Zona kerja bangku dan perkakas tangan'],
            ['kode' => 'AREA-CNC', 'nama' => 'Area CNC', 'keterangan' => 'Zona mesin CNC dan tooling'],
        ] as $row) {
            $areas[$row['kode']] = AreaPenyimpanan::updateOrCreate(['kode' => $row['kode']], $row);
        }

        $lemaris = [];
        foreach ([
            ['key' => 'LEMARI-901', 'area' => 'AREA-UKUR', 'kode' => 'LMR-901', 'nama' => 'Lemari 901'],
            ['key' => 'LOKER-2', 'area' => 'AREA-UKUR', 'kode' => 'LKR-02', 'nama' => 'Loker 2'],
            ['key' => 'RAK-BESI-1', 'area' => 'AREA-BANGKU', 'kode' => 'LMR-RB1', 'nama' => 'Rak Besi 1'],
            ['key' => 'KABINET-TOOL', 'area' => 'AREA-CNC', 'kode' => 'LMR-CNC', 'nama' => 'Kabinet Tooling'],
            ['key' => 'RAK-BAHAN-BUBUT', 'area' => 'AREA-BUBUT', 'kode' => 'LMR-BB1', 'nama' => 'Rak Bahan 1'],
            ['key' => 'LEMARI-CAIRAN', 'area' => 'AREA-BUBUT', 'kode' => 'LMR-CAIR', 'nama' => 'Lemari Cairan'],
            ['key' => 'RAK-BAHAN-FRAIS', 'area' => 'AREA-FRAIS', 'kode' => 'LMR-FR1', 'nama' => 'Rak Bahan'],
        ] as $row) {
            $lemaris[$row['key']] = LemariPenyimpanan::updateOrCreate(
                ['area_id' => $areas[$row['area']]->id, 'kode' => $row['kode']],
                ['nama' => $row['nama']]
            );
        }

        $raks = [];
        foreach ([
            ['key' => 'L901-A', 'lemari' => 'LEMARI-901', 'kode' => 'RAK-A', 'nama' => 'Rak A'],
            ['key' => 'L901-B', 'lemari' => 'LEMARI-901', 'kode' => 'RAK-B', 'nama' => 'Rak B'],
            ['key' => 'RB1-A', 'lemari' => 'RAK-BESI-1', 'kode' => 'RAK-A', 'nama' => 'Rak A'],
            ['key' => 'RB1-B', 'lemari' => 'RAK-BESI-1', 'kode' => 'RAK-B', 'nama' => 'Rak B'],
            ['key' => 'RB1-C', 'lemari' => 'RAK-BESI-1', 'kode' => 'RAK-C', 'nama' => 'Rak C'],
            ['key' => 'CNC-A', 'lemari' => 'KABINET-TOOL', 'kode' => 'RAK-A', 'nama' => 'Rak A'],
        ] as $row) {
            $raks[$row['key']] = RakPenyimpanan::updateOrCreate(
                ['lemari_id' => $lemaris[$row['lemari']]->id, 'kode' => $row['kode']],
                ['nama' => $row['nama']]
            );
        }

        $jenisAlatList = [
            ['kode' => 'ALT-001', 'nama' => 'Mesin bubut', 'kategori' => 'Alat besar', 'jenis_ukur' => 'Alat besar', 'spesifikasi' => 'Krisbow KW15-486 · Swing 330 mm'],
            ['kode' => 'ALT-002', 'nama' => 'Mesin bubut CNC', 'kategori' => 'Alat besar', 'jenis_ukur' => 'Alat besar', 'spesifikasi' => 'GSK 980TDi · 2-Axis Lathe'],
            ['kode' => 'ALT-003', 'nama' => 'Mesin frais', 'kategori' => 'Alat besar', 'jenis_ukur' => 'Alat besar', 'spesifikasi' => 'Universal Milling X6325 · 3 HP'],
            ['kode' => 'ALT-004', 'nama' => 'Mesin bor duduk', 'kategori' => 'Alat besar', 'jenis_ukur' => 'Alat besar', 'spesifikasi' => '16 mm · 5-Speed Pillar Drill'],
            ['kode' => 'ALT-005', 'nama' => 'Kunci pas 17 mm', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => 'Chrome Vanadium · Open End'],
            ['kode' => 'ALT-006', 'nama' => 'Kunci pas 19 mm', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => 'Chrome Vanadium · Open End'],
            ['kode' => 'ALT-007', 'nama' => 'Kunci L set metrik', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => '1.5–10 mm (9 pcs)'],
            ['kode' => 'ALT-008', 'nama' => 'Kikir rata kasar', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => '10 inch · Bastard Cut'],
            ['kode' => 'ALT-009', 'nama' => 'Palu konde 500g', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => 'Ball Peen Hammer · Gagang Fiberglass'],
            ['kode' => 'ALT-010', 'nama' => 'Ragum meja 5 inch', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => 'Bench Vise Swivel Base'],
            ['kode' => 'ALT-011', 'nama' => 'Pahat bubut HSS', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat tangan', 'spesifikasi' => '12x12x200 mm · Bohler'],
            ['kode' => 'ALT-012', 'nama' => 'Dial indicator', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat ukur', 'spesifikasi' => 'Mitutoyo · 0–10 mm (0.01 mm)'],
            ['kode' => 'ALT-013', 'nama' => 'Magnetic stand', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat ukur', 'spesifikasi' => '80 kgf · Flexible Arm'],
            ['kode' => 'ALT-014', 'nama' => 'Busur derajat baja', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat ukur', 'spesifikasi' => 'Universal Bevel Protractor 300 mm'],
            ['kode' => 'ALT-015', 'nama' => 'Height gauge 300 mm', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat ukur', 'spesifikasi' => 'Mitutoyo · Ketelitian 0.02 mm'],
            ['kode' => 'ALT-016', 'nama' => 'Jangka sorong', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat ukur', 'spesifikasi' => '0–150 mm · ketelitian 0.02 mm'],
            ['kode' => 'ALT-017', 'nama' => 'Mikrometer', 'kategori' => 'Alat kecil', 'jenis_ukur' => 'Alat ukur', 'spesifikasi' => '0–25 mm · ketelitian 0.01 mm'],
        ];

        $jenisMap = [];
        foreach ($jenisAlatList as $item) {
            $jenisMap[$item['kode']] = JenisAlat::updateOrCreate(['kode' => $item['kode']], $item);
        }

        $unitConfigs = [
            ['jenis' => 'ALT-001', 'merek' => 'Krisbow', 'area' => 'AREA-BUBUT', 'lemari' => null, 'rak' => null, 'codes' => ['INV0001', 'INV0002', 'INV0027']],
            ['jenis' => 'ALT-002', 'merek' => 'GSK', 'area' => 'AREA-CNC', 'lemari' => null, 'rak' => null, 'codes' => ['INV0003', 'INV0028']],
            ['jenis' => 'ALT-003', 'merek' => 'Universal', 'area' => 'AREA-FRAIS', 'lemari' => null, 'rak' => null, 'codes' => ['INV0004', 'INV0005', 'INV0029']],
            ['jenis' => 'ALT-004', 'merek' => 'Krisbow', 'area' => 'AREA-BANGKU', 'lemari' => null, 'rak' => null, 'codes' => ['INV0006', 'INV0030']],
            ['jenis' => 'ALT-005', 'merek' => 'Tekiro', 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => 'RB1-A', 'codes' => ['INV0008', 'INV0031', 'INV0032']],
            ['jenis' => 'ALT-006', 'merek' => 'Tekiro', 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => 'RB1-A', 'codes' => ['INV0009', 'INV0033', 'INV0034']],
            ['jenis' => 'ALT-007', 'merek' => 'Tekiro', 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => 'RB1-B', 'codes' => ['INV0010', 'INV0035', 'INV0036']],
            ['jenis' => 'ALT-008', 'merek' => 'Nicholson', 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => 'RB1-B', 'codes' => ['INV0011', 'INV0037', 'INV0038']],
            ['jenis' => 'ALT-009', 'merek' => 'Tekiro', 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => 'RB1-C', 'codes' => ['INV0012', 'INV0039', 'INV0040']],
            ['jenis' => 'ALT-010', 'merek' => 'Krisbow', 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => 'RB1-C', 'codes' => ['INV0013', 'INV0041', 'INV0042']],
            ['jenis' => 'ALT-011', 'merek' => 'Bohler', 'area' => 'AREA-CNC', 'lemari' => 'KABINET-TOOL', 'rak' => 'CNC-A', 'codes' => ['INV0025', 'INV0026', 'INV0043', 'INV0044']],
            ['jenis' => 'ALT-012', 'merek' => 'Mitutoyo', 'area' => 'AREA-UKUR', 'lemari' => 'LOKER-2', 'rak' => null, 'codes' => ['INV0016', 'INV0045', 'INV0046']],
            ['jenis' => 'ALT-013', 'merek' => 'Mitutoyo', 'area' => 'AREA-UKUR', 'lemari' => 'LOKER-2', 'rak' => null, 'codes' => ['INV0017', 'INV0047', 'INV0048']],
            ['jenis' => 'ALT-014', 'merek' => 'Mitutoyo', 'area' => 'AREA-UKUR', 'lemari' => 'LEMARI-901', 'rak' => 'L901-B', 'codes' => ['INV0018', 'INV0049']],
            ['jenis' => 'ALT-015', 'merek' => 'Mitutoyo', 'area' => 'AREA-UKUR', 'lemari' => 'LEMARI-901', 'rak' => 'L901-B', 'codes' => ['INV0019', 'INV0050']],
            ['jenis' => 'ALT-016', 'merek' => 'Mitutoyo', 'area' => 'AREA-UKUR', 'lemari' => 'LEMARI-901', 'rak' => 'L901-A', 'codes' => ['INV0020', 'INV0022', 'INV0051', 'INV0052']],
            ['jenis' => 'ALT-017', 'merek' => 'Mitutoyo', 'area' => 'AREA-UKUR', 'lemari' => 'LEMARI-901', 'rak' => 'L901-A', 'codes' => ['INV0021', 'INV0053', 'INV0054']],
        ];

        foreach ($unitConfigs as $cfg) {
            $gambarDummy = match ($jenisMap[$cfg['jenis']]->jenis_ukur) {
                'Alat besar' => 'images/dummy/mesin-besar.svg',
                'Alat ukur' => 'images/dummy/alat-ukur.svg',
                default => 'images/dummy/perkakas-tangan.svg',
            };

            foreach ($cfg['codes'] as $kodeInv) {
                $isRusak = $kodeInv === 'INV0021';
                UnitAlat::updateOrCreate(
                    ['kode_inventaris' => $kodeInv],
                    [
                        'merek' => $cfg['merek'],
                        'jenis_alat_id' => $jenisMap[$cfg['jenis']]->id,
                        'area_id' => $areas[$cfg['area']]->id,
                        'lemari_id' => $cfg['lemari'] ? $lemaris[$cfg['lemari']]->id : null,
                        'rak_id' => $cfg['rak'] ? $raks[$cfg['rak']]->id : null,
                        'kondisi' => $isRusak ? 'Rusak' : 'Baik',
                        'status' => $isRusak ? 'Tidak tersedia' : 'Tersedia',
                        'catatan' => $isRusak ? 'Ratchet macet saat pengembalian' : null,
                        'gambar' => $gambarDummy,
                    ]
                );
            }
        }

        $bahanList = [
            ['kode' => 'BHN-001', 'nama' => 'Besi Silinder ST37', 'merek' => null, 'spesifikasi' => 'Ø25 × 100 mm · Benda kerja bubut', 'satuan' => 'Batang', 'sifat' => 'Sekali habis', 'stok' => 40, 'min_stok' => 10, 'area' => 'AREA-BUBUT', 'lemari' => 'RAK-BAHAN-BUBUT', 'rak' => null],
            ['kode' => 'BHN-002', 'nama' => 'Aluminium Silinder 6061', 'merek' => null, 'spesifikasi' => 'Ø30 × 100 mm · Benda kerja bubut/frais', 'satuan' => 'Batang', 'sifat' => 'Sekali habis', 'stok' => 32, 'min_stok' => 8, 'area' => 'AREA-BUBUT', 'lemari' => 'RAK-BAHAN-BUBUT', 'rak' => null],
            ['kode' => 'BHN-003', 'nama' => 'Plat Baja ST37', 'merek' => null, 'spesifikasi' => '100 × 50 × 5 mm · Benda kerja bangku', 'satuan' => 'Pcs', 'sifat' => 'Sekali habis', 'stok' => 45, 'min_stok' => 10, 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => null],
            ['kode' => 'BHN-004', 'nama' => 'Balok Aluminium 6061', 'merek' => null, 'spesifikasi' => '50 × 50 × 40 mm · Benda kerja frais', 'satuan' => 'Pcs', 'sifat' => 'Sekali habis', 'stok' => 28, 'min_stok' => 6, 'area' => 'AREA-FRAIS', 'lemari' => 'RAK-BAHAN-FRAIS', 'rak' => null],
            ['kode' => 'BHP-001', 'nama' => 'Amplas besi #120', 'merek' => 'Nikken', 'spesifikasi' => 'Lembar 230×280 mm', 'satuan' => 'Lembar', 'sifat' => 'Sekali habis', 'stok' => 60, 'min_stok' => 15, 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => null],
            ['kode' => 'BHP-002', 'nama' => 'Coolant / Oli potong', 'merek' => 'Dromus', 'spesifikasi' => 'Water-soluble 1 Liter', 'satuan' => 'Liter', 'sifat' => 'Sekali habis', 'stok' => 25, 'min_stok' => 10, 'area' => 'AREA-BUBUT', 'lemari' => 'LEMARI-CAIRAN', 'rak' => null],
            ['kode' => 'BHP-003', 'nama' => 'Mata bor HSS 6 mm', 'merek' => 'Nachi', 'spesifikasi' => 'Twist Drill 6 mm', 'satuan' => 'Pcs', 'sifat' => 'Pakai ulang', 'stok' => 30, 'min_stok' => 5, 'area' => 'AREA-CNC', 'lemari' => 'KABINET-TOOL', 'rak' => null],
            ['kode' => 'BHP-004', 'nama' => 'Kain majun katun', 'merek' => null, 'spesifikasi' => 'Lap pembersih mesin', 'satuan' => 'Kg', 'sifat' => 'Sekali habis', 'stok' => 20, 'min_stok' => 4, 'area' => 'AREA-BUBUT', 'lemari' => 'LEMARI-CAIRAN', 'rak' => null],
            ['kode' => 'BHP-005', 'nama' => 'Batu gerinda 8 inch', 'merek' => 'Kinik', 'spesifikasi' => 'Aluminium Oxide #60', 'satuan' => 'Pcs', 'sifat' => 'Pakai ulang', 'stok' => 15, 'min_stok' => 4, 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => null],
            ['kode' => 'BHP-006', 'nama' => 'Sarung tangan kerja katun', 'merek' => null, 'spesifikasi' => 'All size · anti-gores ringan', 'satuan' => 'Pasang', 'sifat' => 'Pakai ulang', 'stok' => 35, 'min_stok' => 6, 'area' => 'AREA-BANGKU', 'lemari' => 'RAK-BESI-1', 'rak' => null],
        ];

        foreach ($bahanList as $b) {
            $status = $b['stok'] <= 0
                ? 'Habis'
                : ($b['stok'] <= $b['min_stok'] ? 'Stok menipis' : 'Tersedia');
            $gambarDummy = str_starts_with($b['kode'], 'BHN-')
                ? 'images/dummy/bahan-logam.svg'
                : 'images/dummy/bahan-konsumsi.svg';

            BahanHabisPakai::updateOrCreate(
                ['kode' => $b['kode']],
                [
                    'nama' => $b['nama'],
                    'merek' => $b['merek'],
                    'spesifikasi' => $b['spesifikasi'],
                    'satuan' => $b['satuan'],
                    'sifat' => $b['sifat'],
                    'stok' => $b['stok'],
                    'min_stok' => $b['min_stok'],
                    'area_id' => $areas[$b['area']]->id,
                    'lemari_id' => $b['lemari'] ? $lemaris[$b['lemari']]->id : null,
                    'rak_id' => $b['rak'] ? $raks[$b['rak']]->id : null,
                    'status' => $status,
                    'gambar' => $gambarDummy,
                ]
            );
        }
    }
}
