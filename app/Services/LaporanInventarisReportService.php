<?php

namespace App\Services;

use App\Models\LaporanInventaris;
use App\Models\LaporanKerusakan;
use App\Models\Peminjaman;
use App\Models\RincianLaporan;
use App\Models\UnitAlat;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class LaporanInventarisReportService
{
    public const VARIAN_SELURUH = 'seluruh';

    public const VARIAN_KONDISI_ALAT = 'kondisi_alat';

    public const VARIAN_STOK_BAHAN = 'stok_bahan';

    public const VARIAN_RUSAK_PEMINJAMAN = 'rusak_peminjaman';

    public function deteksiVarian(string $isiLaporan): string
    {
        $normalized = mb_strtolower(trim($isiLaporan));

        if (str_contains($normalized, 'kondisi alat')) {
            return self::VARIAN_KONDISI_ALAT;
        }

        if (str_contains($normalized, 'rusak')) {
            return self::VARIAN_RUSAK_PEMINJAMAN;
        }

        if (str_contains($normalized, 'stok bahan') || (str_contains($normalized, 'bahan') && ! str_contains($normalized, 'seluruh'))) {
            return self::VARIAN_STOK_BAHAN;
        }

        return self::VARIAN_SELURUH;
    }

    /**
     * Mengembalikan query item snapshot yang wajib ditinjau Kalab sesuai varian laporan.
     */
    public function queryItemTinjauan(LaporanInventaris $laporan): HasMany
    {
        $variant = $this->deteksiVarian((string) $laporan->isi_laporan);

        if ($variant === self::VARIAN_STOK_BAHAN) {
            return $laporan->rincianLaporan()->where(static function ($query): void {
                $query->whereNotNull('bahan_habis_pakai_id')
                    ->orWhere('kategori_salinan', 'like', 'Bahan habis pakai%');
            });
        }

        $alatQuery = $laporan->rincianLaporan()
            ->whereNull('bahan_habis_pakai_id')
            ->where('kategori_salinan', 'not like', 'Bahan habis pakai%');

        if ($variant === self::VARIAN_RUSAK_PEMINJAMAN) {
            return $alatQuery->where(static function ($query): void {
                $query->where('kondisi_stok_salinan', 'Rusak')
                    ->orWhere('status_salinan', 'Tidak tersedia');
            });
        }

        return $alatQuery;
    }

    /**
     * Ringkasan progres tinjauan Kalab untuk satu dokumen laporan inventaris.
     *
     * @return array{
     *     variant: string,
     *     label: string,
     *     label_title: string,
     *     total: int,
     *     reviewed: int,
     *     approved: int,
     *     needs_check: bool,
     *     can_approve_empty: bool
     * }
     */
    public function ringkasanTinjauan(LaporanInventaris $laporan): array
    {
        $variant = $this->deteksiVarian((string) $laporan->isi_laporan);
        $query = $this->queryItemTinjauan($laporan);

        return [
            'variant' => $variant,
            'label' => $this->labelItemTinjauan($variant),
            'label_title' => $this->labelItemTinjauanJudul($variant),
            'total' => (clone $query)->count(),
            'reviewed' => (clone $query)->whereNotNull('tinjauan_kalab')->count(),
            'approved' => (clone $query)->where('tinjauan_kalab', 'Disetujui')->count(),
            'needs_check' => (clone $query)->where('tinjauan_kalab', 'Perlu Cek')->exists(),
            'can_approve_empty' => $variant === self::VARIAN_RUSAK_PEMINJAMAN,
        ];
    }

    public function labelItemTinjauan(string $variant): string
    {
        return match ($variant) {
            self::VARIAN_STOK_BAHAN => 'bahan',
            self::VARIAN_RUSAK_PEMINJAMAN => 'alat bermasalah',
            default => 'alat',
        };
    }

    public function labelItemTinjauanJudul(string $variant): string
    {
        return match ($variant) {
            self::VARIAN_STOK_BAHAN => 'Bahan',
            self::VARIAN_RUSAK_PEMINJAMAN => 'Alat Bermasalah',
            default => 'Alat',
        };
    }

    /**
     * Menyiapkan struktur data lengkap 4 varian laporan untuk Web (Admin & Kalab), PDF, dan Excel.
     *
     * @return array{
     *     variant: string,
     *     title: string,
     *     subtitle: string,
     *     meta: list<array{0: string, 1: string, 2: string, 3: string}>,
     *     sections: list<array{
     *         key: string,
     *         title: string,
     *         reviewable: bool,
     *         columns: list<array{0: string, 1: int, 2?: bool}>,
     *         rows: list<list<string>>,
     *         row_meta: list<array{rincian_id: int|null, tinjauan: string|null, lokasi: string|null}>,
     *         empty_row: list<string>
     *     }>,
     *     review: array{
     *         variant: string,
     *         label: string,
     *         label_title: string,
     *         total: int,
     *         reviewed: int,
     *         approved: int,
     *         needs_check: bool,
     *         can_approve_empty: bool
     *     },
     *     admin_name: string,
     *     kalab_name: string
     * }
     */
    public function siapkanDataLaporan(LaporanInventaris $laporan): array
    {
        $laporan->loadMissing(['admin.user', 'rincianLaporan', 'keputusanPersetujuan.kalab.user']);

        $items = $laporan->rincianLaporan->sortBy('id_rincian_lap')->values();
        $units = $items->filter(
            static fn (RincianLaporan $item): bool => ! $item->bahan_habis_pakai_id
                && ! str_starts_with((string) $item->kategori_salinan, 'Bahan habis pakai')
        )->values();
        $materials = $items->filter(
            static fn (RincianLaporan $item): bool => (bool) $item->bahan_habis_pakai_id
                || str_starts_with((string) $item->kategori_salinan, 'Bahan habis pakai')
        )->values();

        $variant = $this->deteksiVarian((string) $laporan->isi_laporan);

        $unitCodes = [];
        $parsedUnits = [];
        $groups = [];
        $totalTersedia = 0;
        $totalDipinjam = 0;
        $totalRusakAtauTidakTersedia = 0;

        foreach ($units as $item) {
            [$name, $code] = $this->pisahNamaDanKode((string) $item->nama_item_salinan);
            $category = (string) ($item->kategori_salinan ?: '-');
            $specification = $this->rapikanPemisah((string) ($item->spesifikasi_salinan ?: '-'));
            $condition = (string) ($item->kondisi_stok_salinan ?: '-');
            $status = (string) ($item->status_salinan ?: '-');

            if ($code !== '-') {
                $unitCodes[] = $code;
            }

            $isRusak = $condition === 'Rusak' || $status === 'Tidak tersedia';
            $isDipinjam = $status === 'Dipinjam';
            $isTersedia = $status === 'Tersedia' && $condition !== 'Rusak';

            $totalTersedia += $isTersedia ? 1 : 0;
            $totalDipinjam += $isDipinjam ? 1 : 0;
            $totalRusakAtauTidakTersedia += $isRusak ? 1 : 0;

            $parsedUnits[] = [
                'rincian_id' => (int) $item->getKey(),
                'tinjauan' => $item->tinjauan_kalab,
                'lokasi' => $item->lokasi_salinan,
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'specification' => $specification,
                'condition' => $condition,
                'status' => $status,
                'is_rusak' => $isRusak,
            ];

            $groupKey = mb_strtolower(implode('|', [$name, $category]));
            $groups[$groupKey] ??= [
                'name' => $name,
                'category' => $category,
                'specification' => $specification,
                'total' => 0,
                'available' => 0,
                'loaned' => 0,
                'damaged' => 0,
            ];
            $groups[$groupKey]['total']++;
            $groups[$groupKey]['available'] += $isTersedia ? 1 : 0;
            $groups[$groupKey]['loaned'] += $isDipinjam ? 1 : 0;
            $groups[$groupKey]['damaged'] += $isRusak ? 1 : 0;
        }

        $groupList = array_values($groups);
        $groupRows = array_map(
            static fn (array $group, int $index): array => [
                (string) ($index + 1),
                $group['name'],
                $group['category'],
                $group['specification'],
                (string) $group['total'],
                (string) $group['available'],
                (string) $group['loaned'],
                (string) $group['damaged'],
            ],
            $groupList,
            array_keys($groupList)
        );

        $materialRows = [];
        $materialRowMeta = [];
        $materialAttentionRows = [];
        $totalStock = 0;

        foreach ($materials as $index => $item) {
            [$name, $code] = $this->pisahNamaDanKode((string) $item->nama_item_salinan);
            $category = (string) ($item->kategori_salinan ?: 'Bahan habis pakai');
            $nature = trim((string) preg_replace('/^Bahan habis pakai\s*[·|:-]?\s*/iu', '', $category)) ?: '-';
            $specification = $this->rapikanPemisah((string) ($item->spesifikasi_salinan ?: '-'));
            $conditionStock = (string) ($item->kondisi_stok_salinan ?: '');
            $status = (string) ($item->status_salinan ?: '-');

            $stockText = '-';
            $minStockText = '-';
            $stockNumber = null;
            $minStockNumber = null;
            $unitSatuan = '';

            if (preg_match('/Stok\s+(\d+)\s+(.+?);\s*minimum\s+(\d+)\s+(.+)/iu', $conditionStock, $matches) === 1) {
                $stockNumber = (int) $matches[1];
                $minStockNumber = (int) $matches[3];
                $unitSatuan = trim($matches[2]);
                $stockText = $stockNumber . ' ' . $unitSatuan;
                $minStockText = $minStockNumber . ' ' . trim($matches[4]);
                $totalStock += $stockNumber;
            } elseif (preg_match('/Stok\s+(\d+)/i', $conditionStock, $match) === 1) {
                $stockNumber = (int) $match[1];
                $stockText = (string) $stockNumber;
                $totalStock += $stockNumber;
            }

            $materialRows[] = [
                (string) ($index + 1),
                $code,
                $name,
                $specification,
                $nature,
                $stockText,
                $minStockText,
                $status,
            ];
            $materialRowMeta[] = [
                'rincian_id' => (int) $item->getKey(),
                'tinjauan' => $item->tinjauan_kalab,
                'lokasi' => $item->lokasi_salinan,
            ];

            $isLowOrOut = $status !== 'Tersedia'
                || ($stockNumber !== null && $minStockNumber !== null && $stockNumber <= $minStockNumber);

            if ($isLowOrOut) {
                $kekurangan = '-';
                if ($stockNumber !== null && $minStockNumber !== null) {
                    $selisih = max(0, $minStockNumber - $stockNumber);
                    $kekurangan = $selisih . ($unitSatuan !== '' ? ' ' . $unitSatuan : '');
                }

                $materialAttentionRows[] = [
                    (string) (count($materialAttentionRows) + 1),
                    $code,
                    $name,
                    $stockText,
                    $minStockText,
                    $kekurangan,
                    $status,
                ];
            }
        }

        $toolSummaryColumns = [
            ['No', 28],
            ['Nama Alat', 148, true],
            ['Kategori', 84],
            ['Spesifikasi', 260],
            ['Total', 54, true],
            ['Tersedia', 68],
            ['Dipinjam', 68],
            ['Rusak', 68],
        ];
        $materialColumns = [
            ['No', 28],
            ['Kode', 68, true],
            ['Nama Bahan / Barang Habis', 162, true],
            ['Spesifikasi', 214],
            ['Sifat', 78],
            ['Stok', 76, true],
            ['Stok Min.', 72],
            ['Status', 80],
        ];
        $unitDetailColumns = [
            ['No', 28],
            ['No. Inventaris', 88, true],
            ['Nama Alat', 166],
            ['Kategori', 84],
            ['Spesifikasi', 246],
            ['Kondisi', 78],
            ['Status', 88],
        ];

        $emptyMeta = static fn (int $count): array => array_fill(0, $count, [
            'rincian_id' => null,
            'tinjauan' => null,
            'lokasi' => null,
        ]);

        $sections = [];
        $metaRightRow3 = ['Total Alat', count($groups) . ' Jenis Alat (' . $units->count() . ' Unit)'];
        $metaRightRow4 = ['Total Bahan', $materials->count() . ' Jenis Bahan (' . $totalStock . ' Satuan Stok)'];

        if ($variant === self::VARIAN_KONDISI_ALAT) {
            $title = 'LAPORAN INVENTARIS DAN KONDISI ALAT LABORATORIUM';
            $metaRightRow3 = ['Total Alat', count($groups) . ' Jenis Alat (' . $units->count() . ' Unit)'];
            $metaRightRow4 = [
                'Kondisi Alat',
                'Tersedia: ' . $totalTersedia . ' | Dipinjam: ' . $totalDipinjam . ' | Rusak: ' . $totalRusakAtauTidakTersedia,
            ];

            $catatanMap = $this->muatCatatanTerakhirUnit($unitCodes, $laporan->updated_at ?? $laporan->created_at);
            $unitConditionRows = [];
            $unitConditionMeta = [];
            foreach ($parsedUnits as $index => $unit) {
                $unitConditionRows[] = [
                    (string) ($index + 1),
                    $unit['code'],
                    $unit['name'],
                    $unit['category'],
                    $unit['specification'],
                    $unit['condition'],
                    $unit['status'],
                    $catatanMap[strtoupper($unit['code'])] ?? '-',
                ];
                $unitConditionMeta[] = [
                    'rincian_id' => $unit['rincian_id'],
                    'tinjauan' => $unit['tinjauan'],
                    'lokasi' => $unit['lokasi'],
                ];
            }

            $sections[] = [
                'key' => 'rekap_jenis_alat',
                'title' => 'I. REKAPITULASI KONDISI PER JENIS ALAT (' . count($groups) . ' JENIS ALAT - ' . $units->count() . ' UNIT)',
                'reviewable' => false,
                'columns' => $toolSummaryColumns,
                'rows' => $groupRows,
                'row_meta' => $emptyMeta(count($groupRows)),
                'empty_row' => ['-', 'Tidak ada data jenis alat pada snapshot ini', '-', '-', '0', '0', '0', '0'],
            ];
            $sections[] = [
                'key' => 'kondisi_unit_alat',
                'title' => 'II. KONDISI SETIAP UNIT ALAT (' . $units->count() . ' UNIT)',
                'reviewable' => true,
                'columns' => [
                    ['No', 26],
                    ['No. Inventaris', 78, true],
                    ['Nama Alat', 120],
                    ['Kategori', 68],
                    ['Spesifikasi', 178],
                    ['Kondisi', 54],
                    ['Status', 72],
                    ['Catatan Terakhir', 182],
                ],
                'rows' => $unitConditionRows,
                'row_meta' => $unitConditionMeta,
                'empty_row' => ['-', '-', 'Tidak ada data unit alat pada snapshot ini', '-', '-', '-', '-', '-'],
            ];
        } elseif ($variant === self::VARIAN_STOK_BAHAN) {
            $title = 'LAPORAN STOK BAHAN DAN BARANG HABIS PAKAI';
            $metaRightRow3 = ['Total Bahan', $materials->count() . ' Jenis Bahan (' . $totalStock . ' Satuan Stok)'];
            $metaRightRow4 = ['Stok Menipis / Habis', count($materialAttentionRows) . ' Jenis Bahan'];

            $sections[] = [
                'key' => 'rekap_stok_bahan',
                'title' => 'I. REKAPITULASI STOK BAHAN DAN BARANG HABIS PAKAI (' . $materials->count() . ' JENIS BAHAN)',
                'reviewable' => true,
                'columns' => $materialColumns,
                'rows' => $materialRows,
                'row_meta' => $materialRowMeta,
                'empty_row' => ['-', '-', 'Tidak ada data bahan pada snapshot ini', '-', '-', '-', '-', '-'],
            ];
            $sections[] = [
                'key' => 'bahan_perhatian',
                'title' => 'II. BAHAN YANG PERLU DIPERHATIKAN - STOK MENIPIS / HABIS (' . count($materialAttentionRows) . ' JENIS BAHAN)',
                'reviewable' => false,
                'columns' => [
                    ['No', 30],
                    ['Kode', 78, true],
                    ['Nama Bahan / Barang Habis', 260],
                    ['Stok', 96, true],
                    ['Stok Min.', 96],
                    ['Kekurangan', 108],
                    ['Status', 110],
                ],
                'rows' => $materialAttentionRows,
                'row_meta' => $emptyMeta(count($materialAttentionRows)),
                'empty_row' => ['-', '-', 'Semua bahan masih di atas stok minimum', '-', '-', '-', '-'],
            ];
        } elseif ($variant === self::VARIAN_RUSAK_PEMINJAMAN) {
            $title = 'LAPORAN ALAT RUSAK, PERBAIKAN, DAN PEMINJAMAN';

            $damagedUnits = array_values(array_filter(
                $parsedUnits,
                static fn (array $unit): bool => $unit['is_rusak']
            ));
            $damagedUnitRows = [];
            $damagedUnitMeta = [];
            foreach ($damagedUnits as $index => $unit) {
                $damagedUnitRows[] = [
                    (string) ($index + 1),
                    $unit['code'],
                    $unit['name'],
                    $unit['category'],
                    $unit['specification'],
                    $unit['condition'],
                    $unit['status'],
                ];
                $damagedUnitMeta[] = [
                    'rincian_id' => $unit['rincian_id'],
                    'tinjauan' => $unit['tinjauan'],
                    'lokasi' => $unit['lokasi'],
                ];
            }

            $kerusakanList = LaporanKerusakan::with(['unitAlat', 'bahanHabisPakai'])
                ->latest('id_kerusakan')
                ->get();
            $kerusakanBerjalan = $kerusakanList
                ->filter(static fn (LaporanKerusakan $item): bool => ! in_array($item->status, ['Selesai', 'Diperbaiki', 'Dihapuskan', 'Ditolak Kalab'], true))
                ->count();
            $damageRows = $kerusakanList->values()->map(
                static fn (LaporanKerusakan $item, int $index): array => [
                    (string) ($index + 1),
                    'DMG-' . str_pad((string) $item->getKey(), 2, '0', STR_PAD_LEFT),
                    (string) ($item->unitAlat?->kode_inventaris ?? $item->bahanHabisPakai?->kode ?? '-'),
                    (string) ($item->nama_alat_unit ?: '-'),
                    (string) ($item->bagian_rusak ?: '-'),
                    (string) ($item->tindak_lanjut ?: '-'),
                    (string) ($item->status ?: '-'),
                ]
            )->all();

            $peminjamanList = Peminjaman::with([
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.unitAlat.jenisAlat',
                'rincian.bahanHabisPakai',
            ])->latest('id')->get();
            $peminjamanAktifAtauDiajukan = $peminjamanList
                ->filter(static fn (Peminjaman $loan): bool => in_array($loan->status, ['Diajukan', 'Aktif', 'Terlambat'], true))
                ->count();
            $loanRows = $peminjamanList->values()->map(function (Peminjaman $loan, int $index): array {
                $peminjamLabel = filled($loan->nama_kelompok)
                    ? trim($loan->nama_peminjam . ' | ' . $loan->nama_kelompok)
                    : (string) ($loan->nama_peminjam ?: '-');
                $batasTanggal = $loan->tanggal_rencana_kembali?->format('d/m/Y') ?? '';
                $batasWaktu = filled($loan->waktu_rencana_kembali) ? substr((string) $loan->waktu_rencana_kembali, 0, 5) : '';
                $batasKembali = trim($batasTanggal . ' ' . $batasWaktu) ?: '-';

                return [
                    (string) ($index + 1),
                    (string) ($loan->kode_peminjaman ?: ('PJ-' . $loan->getKey())),
                    $peminjamLabel,
                    (string) ($loan->jenis_peminjaman ?: '-'),
                    $this->rapikanPemisah($loan->ringkasanIsi()),
                    $batasKembali,
                    (string) ($loan->status ?: '-'),
                ];
            })->all();

            $metaRightRow3 = [
                'Alat Rusak / Tidak Tersedia',
                count($damagedUnits) . ' Unit | Pengajuan Kerusakan: ' . $kerusakanList->count() . ' (' . $kerusakanBerjalan . ' Berjalan)',
            ];
            $metaRightRow4 = [
                'Peminjaman',
                $peminjamanList->count() . ' Transaksi (' . $peminjamanAktifAtauDiajukan . ' Aktif / Diajukan) | Dipinjam: ' . $totalDipinjam . ' Unit',
            ];

            $sections[] = [
                'key' => 'daftar_alat_rusak',
                'title' => 'I. DAFTAR ALAT RUSAK / TIDAK TERSEDIA (' . count($damagedUnits) . ' UNIT)',
                'reviewable' => true,
                'columns' => $unitDetailColumns,
                'rows' => $damagedUnitRows,
                'row_meta' => $damagedUnitMeta,
                'empty_row' => ['-', '-', 'Tidak ada alat rusak atau tidak tersedia', '-', '-', '-', '-'],
            ];
            $sections[] = [
                'key' => 'pengajuan_kerusakan',
                'title' => 'II. PENGAJUAN KERUSAKAN DAN PERBAIKAN (' . $kerusakanList->count() . ' PENGAJUAN)',
                'reviewable' => false,
                'columns' => [
                    ['No', 26],
                    ['ID', 64, true],
                    ['No. Inventaris', 80],
                    ['Nama Alat', 148],
                    ['Bagian Rusak', 208],
                    ['Tindak Lanjut', 136],
                    ['Status', 116],
                ],
                'rows' => $damageRows,
                'row_meta' => $emptyMeta(count($damageRows)),
                'empty_row' => ['-', '-', '-', 'Belum ada pengajuan kerusakan dan perbaikan', '-', '-', '-'],
            ];
            $sections[] = [
                'key' => 'riwayat_peminjaman',
                'title' => 'III. RIWAYAT PEMINJAMAN ALAT DAN BAHAN (' . $peminjamanList->count() . ' TRANSAKSI)',
                'reviewable' => false,
                'columns' => [
                    ['No', 26],
                    ['ID', 82, true],
                    ['Peminjam', 138],
                    ['Jenis Peminjaman', 136],
                    ['Isi Peminjaman', 214],
                    ['Batas Kembali', 98],
                    ['Status', 84],
                ],
                'rows' => $loanRows,
                'row_meta' => $emptyMeta(count($loanRows)),
                'empty_row' => ['-', '-', 'Belum ada transaksi peminjaman', '-', '-', '-', '-'],
            ];
        } else {
            $title = 'LAPORAN RESMI INVENTARIS ALAT DAN BAHAN LABORATORIUM';
            $unitRows = [];
            $unitMeta = [];
            foreach ($parsedUnits as $index => $unit) {
                $unitRows[] = [
                    (string) ($index + 1),
                    $unit['code'],
                    $unit['name'],
                    $unit['category'],
                    $unit['specification'],
                    $unit['condition'],
                    $unit['status'],
                ];
                $unitMeta[] = [
                    'rincian_id' => $unit['rincian_id'],
                    'tinjauan' => $unit['tinjauan'],
                    'lokasi' => $unit['lokasi'],
                ];
            }

            $sections[] = [
                'key' => 'rekap_stok_alat',
                'title' => 'I. REKAPITULASI STOK PER JENIS ALAT (' . count($groups) . ' JENIS ALAT - ' . $units->count() . ' UNIT)',
                'reviewable' => false,
                'columns' => $toolSummaryColumns,
                'rows' => $groupRows,
                'row_meta' => $emptyMeta(count($groupRows)),
                'empty_row' => ['-', 'Tidak ada data jenis alat pada snapshot ini', '-', '-', '0', '0', '0', '0'],
            ];
            $sections[] = [
                'key' => 'daftar_bahan',
                'title' => 'II. DAFTAR BAHAN DAN BARANG HABIS PAKAI (' . $materials->count() . ' JENIS BAHAN)',
                'reviewable' => false,
                'columns' => $materialColumns,
                'rows' => $materialRows,
                'row_meta' => $materialRowMeta,
                'empty_row' => ['-', '-', 'Tidak ada data bahan pada snapshot ini', '-', '-', '-', '-', '-'],
            ];
            $sections[] = [
                'key' => 'rincian_unit_alat',
                'title' => 'III. RINCIAN SELURUH UNIT ALAT INVENTARIS (' . $units->count() . ' UNIT)',
                'reviewable' => true,
                'columns' => $unitDetailColumns,
                'rows' => $unitRows,
                'row_meta' => $unitMeta,
                'empty_row' => ['-', '-', 'Tidak ada data unit alat pada snapshot ini', '-', '-', '-', '-'],
            ];
        }

        $latestDecision = $laporan->keputusanPersetujuan->sortByDesc('waktu')->first();
        $reviewSummary = $this->ringkasanTinjauan($laporan);

        return [
            'variant' => $variant,
            'title' => $title,
            'subtitle' => 'Lab Permesinan - Jurusan Teknik Mesin',
            'meta' => [
                ['Nomor Dokumen', (string) $laporan->nomor_dokumen, 'Status Dokumen', (string) $laporan->status_laporan],
                ['Isi Laporan', (string) $laporan->isi_laporan, 'Laboratorium', 'Lab Permesinan'],
                ['Periode Laporan', (string) $laporan->periode, $metaRightRow3[0], $metaRightRow3[1]],
                ['Tanggal Cetak', now()->format('d/m/Y'), $metaRightRow4[0], $metaRightRow4[1]],
            ],
            'sections' => $sections,
            'review' => $reviewSummary,
            'admin_name' => $laporan->admin?->user?->name ?? 'Admin tidak tercatat',
            'kalab_name' => $latestDecision?->kalab?->user?->name ?? 'Belum ditinjau',
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function pisahNamaDanKode(string $value): array
    {
        if (preg_match('/^(.*?)\s+((?:INV\d+)|(?:[A-Z]{2,5}-[A-Z0-9-]+))$/i', trim($value), $matches) === 1) {
            return [trim($matches[1]), strtoupper($matches[2])];
        }

        return [trim($value), '-'];
    }

    private function rapikanPemisah(string $value): string
    {
        $replaced = str_replace(
            [' · ', '·', '×', '–', '—', 'Ø', 'ø'],
            [' | ', ' | ', 'x', '-', '-', 'Dia ', 'Dia '],
            $value
        );

        $cleaned = trim((string) preg_replace('/\s{2,}/', ' ', $replaced));

        return $cleaned !== '' ? $cleaned : '-';
    }

    /**
     * @param  list<string>  $unitCodes
     * @return array<string, string>
     */
    private function muatCatatanTerakhirUnit(array $unitCodes, ?CarbonInterface $batasWaktu = null): array
    {
        if ($unitCodes === []) {
            return [];
        }

        /** @var Collection<int, UnitAlat> $units */
        $units = UnitAlat::query()
            ->whereIn('kode_inventaris', array_values(array_unique($unitCodes)))
            ->with(['riwayat' => static function ($query) use ($batasWaktu): void {
                if ($batasWaktu !== null) {
                    $query->where('created_at', '<=', $batasWaktu);
                }

                $query->latest('tanggal_kejadian')->latest('id');
            }])
            ->get();

        $result = [];
        foreach ($units as $unit) {
            $kode = strtoupper((string) $unit->kode_inventaris);
            $riwayatTerbaru = $unit->riwayat->first();

            if ($riwayatTerbaru) {
                $tanggal = $riwayatTerbaru->tanggal_kejadian?->format('d/m');
                $kejadian = trim((string) $riwayatTerbaru->kejadian);
                $result[$kode] = $tanggal ? ($tanggal . ': ' . $kejadian) : ($kejadian ?: '-');
            } elseif (filled($unit->catatan)) {
                $result[$kode] = trim((string) $unit->catatan);
            } else {
                $result[$kode] = '-';
            }
        }

        return $result;
    }
}
