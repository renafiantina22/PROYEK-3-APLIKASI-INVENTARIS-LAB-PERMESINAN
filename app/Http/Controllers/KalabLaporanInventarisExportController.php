<?php

namespace App\Http\Controllers;

use App\Models\LaporanInventaris;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KalabLaporanInventarisExportController extends Controller
{
    public function pdf(LaporanInventaris $laporanInventaris): Response
    {
        $laporanInventaris->load(['admin.user', 'rincianLaporan', 'keputusanPersetujuan.kalab.user']);

        return response($this->buatPdf($laporanInventaris), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->namaFile($laporanInventaris, 'pdf') . '"',
        ]);
    }

    public function excel(LaporanInventaris $laporanInventaris): StreamedResponse
    {
        $laporanInventaris->load(['admin.user', 'rincianLaporan']);

        $escape = static function (mixed $value): string {
            $value = (string) ($value ?? '—');
            if (preg_match('/^\s*[=+@-]/u', $value) === 1) {
                $value = "'" . $value;
            }

            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        return response()->streamDownload(function () use ($laporanInventaris, $escape): void {
            echo "\xEF\xBB\xBF";
            ?>
            <!DOCTYPE html>
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head>
              <meta charset="UTF-8">
              <style>
                body { font-family: Arial, sans-serif; color: #172b21; }
                table { border-collapse: collapse; width: 100%; margin-bottom: 16px; }
                th, td { border: 1px solid #9ab5a5; padding: 6px 8px; vertical-align: top; mso-number-format: "\\@"; }
                th { background: #eaf4ee; font-weight: bold; }
                .title { font-size: 16pt; font-weight: bold; border: 0; }
                .label { font-weight: bold; width: 190px; background: #f5f8f6; }
              </style>
            </head>
            <body>
              <table>
                <tr><td colspan="2" class="title">Laporan Inventaris Laboratorium</td></tr>
                <tr><td class="label">Nomor Dokumen</td><td><?= $escape($laporanInventaris->nomor_dokumen) ?></td></tr>
                <tr><td class="label">Isi Laporan</td><td><?= $escape($laporanInventaris->isi_laporan) ?></td></tr>
                <tr><td class="label">Periode</td><td><?= $escape($laporanInventaris->kategori_periode . ' · ' . $laporanInventaris->periode) ?></td></tr>
                <tr><td class="label">Status Laporan</td><td><?= $escape($laporanInventaris->status_laporan) ?></td></tr>
                <tr><td class="label">Status / Keputusan Kalab</td><td><?= $escape($laporanInventaris->status_kalab ?: 'Belum Ditinjau') ?><?= $laporanInventaris->keputusan_kalab ? ' · ' . $escape($laporanInventaris->keputusan_kalab) : '' ?></td></tr>
                <tr><td class="label">Dibuat oleh</td><td><?= $escape($laporanInventaris->admin?->user?->name ?? 'Admin tidak tercatat') ?></td></tr>
                <tr><td class="label">Tanggal dibuat</td><td><?= $escape($laporanInventaris->created_at?->format('d/m/Y H:i')) ?></td></tr>
                <tr><td class="label">Catatan pengantar</td><td><?= $escape($laporanInventaris->catatan_pengantar) ?></td></tr>
                <tr><td class="label">Catatan revisi Kalab</td><td><?= $escape($laporanInventaris->catatan_revisi) ?></td></tr>
              </table>
              <table>
                <thead><tr><th>No.</th><th>Nama item (snapshot)</th><th>Kategori</th><th>Spesifikasi</th><th>Lokasi</th><th>Kondisi / stok</th><th>Status</th><th>Tinjauan Kalab</th></tr></thead>
                <tbody>
                <?php foreach ($laporanInventaris->rincianLaporan as $index => $item): ?>
                  <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= $escape($item->nama_item_salinan) ?></td>
                    <td><?= $escape($item->kategori_salinan) ?></td>
                    <td><?= $escape($item->spesifikasi_salinan) ?></td>
                    <td><?= $escape($item->lokasi_salinan) ?></td>
                    <td><?= $escape($item->kondisi_stok_salinan) ?></td>
                    <td><?= $escape($item->status_salinan) ?></td>
                    <td><?= $escape($item->tinjauan_kalab ?: 'Belum ditinjau') ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </body>
            </html>
            <?php
        }, $this->namaFile($laporanInventaris, 'xls'), [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    private function buatPdf(LaporanInventaris $laporan): string
    {
        $plain = static function (mixed $value): string {
            $value = (string) ($value ?? '-');
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

            return trim(preg_replace('/[^\x20-\x7E]/', '', $ascii === false ? $value : $ascii)) ?: '-';
        };
        $items = $laporan->rincianLaporan;
        $units = $items->filter(fn ($item): bool => ! $item->bahan_habis_pakai_id && ! str_starts_with((string) $item->kategori_salinan, 'Bahan habis pakai'));
        $materials = $items->filter(fn ($item): bool => $item->bahan_habis_pakai_id || str_starts_with((string) $item->kategori_salinan, 'Bahan habis pakai'));
        $splitCode = static function (string $value): array {
            if (preg_match('/^(.*?)\s+((?:INV\d+)|(?:[A-Z]{2,5}-\d{3,}))$/i', trim($value), $matches) === 1) {
                return [trim($matches[1]), strtoupper($matches[2])];
            }

            return [trim($value), '-'];
        };

        $unitRows = [];
        $groups = [];
        foreach ($units as $item) {
            [$name, $code] = $splitCode((string) $item->nama_item_salinan);
            $category = (string) ($item->kategori_salinan ?: '-');
            $specification = (string) ($item->spesifikasi_salinan ?: '-');
            $condition = (string) ($item->kondisi_stok_salinan ?: '-');
            $status = (string) ($item->status_salinan ?: '-');
            $unitRows[] = [$code, $name, $category, $specification, $condition, $status];

            $key = mb_strtolower(implode('|', [$name, $category, $specification]));
            $groups[$key] ??= [
                'name' => $name,
                'category' => $category,
                'specification' => $specification,
                'total' => 0,
                'available' => 0,
                'loaned' => 0,
                'damaged' => 0,
            ];
            $groups[$key]['total']++;
            $groups[$key]['available'] += $status === 'Tersedia' && $condition !== 'Rusak' ? 1 : 0;
            $groups[$key]['loaned'] += $status === 'Dipinjam' ? 1 : 0;
            $groups[$key]['damaged'] += $condition === 'Rusak' || $status === 'Tidak tersedia' ? 1 : 0;
        }

        $materialRows = [];
        $materialAttentionRows = [];
        foreach ($materials as $item) {
            [$name, $code] = $splitCode((string) $item->nama_item_salinan);
            $category = (string) ($item->kategori_salinan ?: 'Bahan habis pakai');
            $nature = trim((string) preg_replace('/^Bahan habis pakai\s*[·-]?\s*/i', '', $category)) ?: '-';
            $conditionStock = (string) ($item->kondisi_stok_salinan ?: '');
            $stock = '-';
            $minimum = '-';
            if (preg_match('/Stok\s+(\d+)\s+(.+?);\s*minimum\s+(\d+)\s+(.+)/iu', $conditionStock, $matches) === 1) {
                $stock = $matches[1] . ' ' . trim($matches[2]);
                $minimum = $matches[3] . ' ' . trim($matches[4]);
            }
            $material = [$code, $name, $item->spesifikasi_salinan ?: '-', $nature, $stock, $minimum, $item->status_salinan ?: '-'];
            $materialRows[] = $material;
            $stockNumber = preg_match('/^\d+/', $stock, $stockMatch) === 1 ? (int) $stockMatch[0] : null;
            $minimumNumber = preg_match('/^\d+/', $minimum, $minimumMatch) === 1 ? (int) $minimumMatch[0] : null;
            if ($item->status_salinan !== 'Tersedia' || ($stockNumber !== null && $minimumNumber !== null && $stockNumber <= $minimumNumber)) {
                $materialAttentionRows[] = [$code, $name, $stock, $minimum, $item->status_salinan ?: '-'];
            }
        }

        $groupRows = array_map(static fn (array $group): array => [
            $group['name'], $group['category'], $group['specification'],
            (string) $group['total'], (string) $group['available'], (string) $group['loaned'], (string) $group['damaged'],
        ], array_values($groups));
        $inventoryCategory = (string) $laporan->isi_laporan;
        $isAll = str_contains(mb_strtolower($inventoryCategory), 'seluruh alat dan bahan');
        $isCondition = str_contains(mb_strtolower($inventoryCategory), 'kondisi alat');
        $isDamage = str_contains(mb_strtolower($inventoryCategory), 'rusak');
        $totalStock = 0;
        foreach ($materials as $item) {
            if (preg_match('/Stok\s+(\d+)/i', (string) $item->kondisi_stok_salinan, $match) === 1) {
                $totalStock += (int) $match[1];
            }
        }

        $sections = [];
        $toolSummaryColumns = [
            ['No', 30], ['Nama Alat', 150, true], ['Kategori', 90], ['Spesifikasi', 255],
            ['Total', 48, true], ['Tersedia', 58], ['Dipinjam', 62], ['Rusak', 85],
        ];
        $detailColumns = [
            ['No', 30], ['No. Inventaris', 90, true], ['Nama Alat', 165], ['Kategori', 85],
            ['Spesifikasi', 235], ['Kondisi', 85], ['Status', 88],
        ];
        $materialColumns = [
            ['No', 30], ['Kode', 70, true], ['Nama Bahan / Barang Habis Pakai', 160, true],
            ['Spesifikasi', 205], ['Sifat', 80], ['Stok', 70, true], ['Stok Min.', 70], ['Status', 88],
        ];

        if ($isAll || $isCondition) {
            $sectionTitle = $isCondition
                ? 'I. REKAPITULASI KONDISI PER JENIS ALAT (' . count($groups) . ' JENIS - ' . $units->count() . ' UNIT)'
                : 'I. REKAPITULASI STOK PER JENIS ALAT (' . count($groups) . ' JENIS - ' . $units->count() . ' UNIT)';
            $sections[] = [$sectionTitle, $toolSummaryColumns, array_map(
                static fn (array $row, int $index): array => [$index + 1, ...$row],
                $groupRows,
                array_keys($groupRows)
            )];
        }

        if ($isAll) {
            $sections[] = [
                'II. DAFTAR BAHAN DAN BARANG HABIS PAKAI (' . $materials->count() . ' JENIS BAHAN)',
                $materialColumns,
                array_map(static fn (array $row, int $index): array => [$index + 1, ...$row], $materialRows, array_keys($materialRows)),
            ];
        } elseif (! $isCondition && ! $isDamage) {
            $sections[] = [
                'I. REKAPITULASI STOK BAHAN DAN BARANG HABIS PAKAI (' . $materials->count() . ' JENIS BAHAN)',
                $materialColumns,
                array_map(static fn (array $row, int $index): array => [$index + 1, ...$row], $materialRows, array_keys($materialRows)),
            ];
        }

        if ($isAll || $isCondition) {
            $title = $isCondition
                ? 'II. KONDISI SETIAP UNIT ALAT (' . $units->count() . ' UNIT)'
                : 'III. RINCIAN SELURUH UNIT ALAT INVENTARIS (' . $units->count() . ' UNIT)';
            $sections[] = [
                $title,
                $detailColumns,
                array_map(static fn (array $row, int $index): array => [$index + 1, ...$row], $unitRows, array_keys($unitRows)),
            ];
        } elseif ($isDamage) {
            $damaged = array_values(array_filter($unitRows, static fn (array $row): bool => $row[4] === 'Rusak' || $row[5] === 'Tidak tersedia'));
            $sections[] = [
                'I. DAFTAR ALAT RUSAK / TIDAK TERSEDIA PADA SNAPSHOT (' . count($damaged) . ' UNIT)',
                $detailColumns,
                array_map(static fn (array $row, int $index): array => [$index + 1, ...$row], $damaged, array_keys($damaged)),
            ];
            $sections[] = [
                'CATATAN DATA',
                [['Informasi', 778]],
                [['Snapshot laporan ini menyimpan inventaris alat dan bahan. Rincian transaksi peminjaman dan laporan kerusakan tidak tersimpan di rincian laporan.']],
            ];
        } elseif (! $isAll && ! $isCondition) {
            $sections[] = [
                'II. BAHAN DENGAN STOK MENIPIS / HABIS (' . count($materialAttentionRows) . ' JENIS)',
                [['No', 30], ['Kode', 80, true], ['Nama Bahan', 280], ['Stok', 120], ['Stok Min.', 120], ['Status', 148]],
                array_map(static fn (array $row, int $index): array => [$index + 1, ...$row], $materialAttentionRows, array_keys($materialAttentionRows)),
            ];
        }

        $title = $isAll
            ? 'LAPORAN RESMI INVENTARIS ALAT DAN BAHAN LABORATORIUM'
            : ($isCondition ? 'LAPORAN INVENTARIS DAN KONDISI ALAT LABORATORIUM' : ($isDamage ? 'LAPORAN ALAT RUSAK, PERBAIKAN, DAN PEMINJAMAN' : 'LAPORAN STOK BAHAN DAN BARANG HABIS PAKAI'));
        $meta = [
            ['Nomor Dokumen', $laporan->nomor_dokumen, 'Status Dokumen', $laporan->status_laporan],
            ['Isi Laporan', $laporan->isi_laporan, 'Laboratorium', 'Lab Permesinan'],
            ['Periode Laporan', $laporan->periode, 'Total Alat', count($groups) . ' jenis (' . $units->count() . ' unit)'],
            ['Tanggal Cetak', now()->format('d/m/Y'), 'Total Bahan', $materials->count() . ' jenis (' . $totalStock . ' satuan stok)'],
        ];

        $pageWidth = 842;
        $pageHeight = 595;
        $margin = 32;
        $contentWidth = $pageWidth - 2 * $margin;
        $pages = [];
        $commands = [];
        $cursor = 562;
        $escapeText = static fn (string $value): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
        $drawText = static function (string $value, float $x, float $y, float $size = 8, bool $bold = false) use (&$commands, $plain, $escapeText): void {
            $font = $bold ? 'F2' : 'F1';
            $commands[] = 'BT /' . $font . ' ' . $size . ' Tf ' . number_format($x, 1, '.', '') . ' ' . number_format($y, 1, '.', '') . ' Td (' . $escapeText($plain($value)) . ') Tj ET';
        };
        $drawRect = static function (float $x, float $y, float $width, float $height, float $lineWidth = 0.55) use (&$commands): void {
            $commands[] = 'q 0 0 0 RG ' . $lineWidth . ' w ' . number_format($x, 1, '.', '') . ' ' . number_format($y, 1, '.', '') . ' ' . number_format($width, 1, '.', '') . ' ' . number_format($height, 1, '.', '') . ' re S Q';
        };
        $startPage = static function () use (&$pages, &$commands, &$cursor): void {
            if ($commands !== []) {
                $pages[] = $commands;
            }
            $commands = [];
            $cursor = 562;
        };
        $wrap = static function (string $value, int $maxChars) use ($plain): array {
            $value = $plain($value);
            return $value === '-' ? ['-'] : explode("\n", wordwrap($value, max(4, $maxChars), "\n", true));
        };

        $drawText($title, $margin, $cursor - 12, 13, true);
        $drawText('Lab Permesinan - Jurusan Teknik Mesin', $margin, $cursor - 26, 9, false);
        $drawRect($margin, $cursor - 32, $contentWidth, 0.8, 1.0);
        $cursor -= 40;
        $metaHeight = 60;
        $drawRect($margin, $cursor - $metaHeight, $contentWidth, $metaHeight);
        foreach ($meta as $index => [$leftLabel, $leftValue, $rightLabel, $rightValue]) {
            $rowY = $cursor - 14 - ($index * 13);
            $drawText($leftLabel . ': ' . $leftValue, $margin + 10, $rowY, 8, $index === 0);
            $drawText($rightLabel . ': ' . $rightValue, $margin + 390, $rowY, 8, $index === 0);
        }
        $cursor -= $metaHeight + 12;

        $drawTableHeader = static function (array $columns) use (&$cursor, $margin, $drawRect, $drawText, $wrap): void {
            $wrapped = array_map(static fn (array $column): array => $wrap($column[0], (int) floor(($column[1] - 8) / 4.2)), $columns);
            $lineCount = max(array_map('count', $wrapped));
            $height = 5 + ($lineCount * 9);
            $x = $margin;
            foreach ($columns as $index => $column) {
                $width = $column[1];
                $drawRect($x, $cursor - $height, $width, $height, 0.8);
                foreach ($wrapped[$index] as $lineIndex => $line) {
                    $drawText($line, $x + 4, $cursor - 11 - ($lineIndex * 8.5), 7.2, true);
                }
                $x += $width;
            }
            $cursor -= $height;
        };
        $drawTableRow = static function (array $columns, array $row) use (&$cursor, $margin, $drawRect, $drawText, $wrap): float {
            $wrapped = [];
            foreach ($columns as $index => $column) {
                $wrapped[] = $wrap((string) ($row[$index] ?? '-'), (int) floor(($column[1] - 8) / 4.0));
            }
            $height = 5 + (max(array_map('count', $wrapped)) * 9);
            $x = $margin;
            foreach ($columns as $index => $column) {
                $drawRect($x, $cursor - $height, $column[1], $height, 0.45);
                foreach ($wrapped[$index] as $lineIndex => $line) {
                    $drawText($line, $x + 4, $cursor - 11 - ($lineIndex * 8.5), 7.0, (bool) ($column[2] ?? false));
                }
                $x += $column[1];
            }
            $cursor -= $height;

            return $height;
        };

        foreach ($sections as [$sectionTitle, $columns, $rows]) {
            if ($cursor < 74) {
                $startPage();
            }
            $drawRect($margin, $cursor - 17, $contentWidth, 17, 0.8);
            $drawText($sectionTitle, $margin + 6, $cursor - 12, 8.2, true);
            $cursor -= 17;
            $drawTableHeader($columns);
            if ($rows === []) {
                $rows = [array_merge(['-'], ['Tidak ada data pada snapshot laporan ini.'], array_fill(0, count($columns) - 2, '-'))];
            }
            foreach ($rows as $row) {
                $estimatedLines = 1;
                foreach ($columns as $index => $column) {
                    $estimatedLines = max(
                        $estimatedLines,
                        count($wrap((string) ($row[$index] ?? '-'), (int) floor(($column[1] - 8) / 4.0)))
                    );
                }
                $estimatedHeight = 5 + ($estimatedLines * 9);
                if ($cursor - $estimatedHeight < 42) {
                    $startPage();
                    $drawTableHeader($columns);
                }
                $drawTableRow($columns, $row);
            }
            $cursor -= 10;
        }

        $latestDecision = $laporan->keputusanPersetujuan->sortByDesc('waktu')->first();
        $adminName = $laporan->admin?->user?->name ?? 'Admin tidak tercatat';
        $kalabName = $latestDecision?->kalab?->user?->name ?? 'Belum ditinjau';
        if ($cursor - 58 < 42) {
            $startPage();
        }
        $signatureWidth = $contentWidth / 2;
        $drawRect($margin, $cursor - 58, $contentWidth, 58, 0.7);
        $drawRect($margin + $signatureWidth, $cursor - 58, 0, 58, 0.7);
        $drawText('Disusun oleh,', $margin + 14, $cursor - 16, 8, true);
        $drawText('Admin Laboratorium', $margin + 14, $cursor - 29, 8, false);
        $drawText($adminName, $margin + 14, $cursor - 48, 8, true);
        $drawText('Diperiksa oleh,', $margin + $signatureWidth + 14, $cursor - 16, 8, true);
        $drawText('Kepala Laboratorium', $margin + $signatureWidth + 14, $cursor - 29, 8, false);
        $drawText($kalabName, $margin + $signatureWidth + 14, $cursor - 48, 8, true);
        $commands[] = 'q 0 0 0 RG 0.7 w ' . number_format($margin + $signatureWidth, 1, '.', '') . ' ' . number_format($cursor - 58, 1, '.', '') . ' m ' . number_format($margin + $signatureWidth, 1, '.', '') . ' ' . number_format($cursor, 1, '.', '') . ' l S Q';
        $pages[] = $commands;

        $objects = [];
        $addObject = static function (string $content) use (&$objects): int {
            $objects[] = $content;
            return count($objects);
        };
        $fontId = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');
        $boldFontId = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>');
        $pagesId = $addObject('');
        $pageIds = [];
        foreach ($pages as $pageIndex => $pageCommands) {
            $footer = $plain($laporan->nomor_dokumen) . ' | Lab Permesinan | Halaman ' . ($pageIndex + 1) . ' dari ' . count($pages);
            $footer = $escapeText($footer);
            $pageCommands[] = 'BT /F1 7.5 Tf ' . $margin . ' 18 Td (' . $footer . ') Tj ET';
            $stream = implode("\n", $pageCommands);
            $contentId = $addObject('<< /Length ' . strlen($stream) . ">>\nstream\n{$stream}\nendstream");
            $pageIds[] = $addObject('<< /Type /Page /Parent ' . $pagesId . ' 0 R /MediaBox [0 0 ' . $pageWidth . ' ' . $pageHeight . '] /Resources << /Font << /F1 ' . $fontId . ' 0 R /F2 ' . $boldFontId . ' 0 R >> >> /Contents ' . $contentId . ' 0 R >>');
        }
        $objects[$pagesId - 1] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageIds)) . '] /Count ' . count($pageIds) . ' >>';
        $catalogId = $addObject('<< /Type /Catalog /Pages ' . $pagesId . ' 0 R >>');
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n{$object}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root {$catalogId} 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function namaFile(LaporanInventaris $laporan, string $ekstensi): string
    {
        $nomor = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $laporan->nomor_dokumen);

        return trim($nomor, '-') . '.' . $ekstensi;
    }
}
