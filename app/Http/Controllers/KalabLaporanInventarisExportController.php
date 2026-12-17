<?php

namespace App\Http\Controllers;

use App\Models\LaporanInventaris;
use App\Services\LaporanInventarisReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class KalabLaporanInventarisExportController extends Controller
{
    public function __construct(private readonly LaporanInventarisReportService $reportService) {}

    public function pdf(LaporanInventaris $laporanInventaris): Response|RedirectResponse
    {
        try {
            $dataLaporan = $this->reportService->siapkanDataLaporan($laporanInventaris);

            return response($this->buatPdf($laporanInventaris, $dataLaporan), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $this->namaFile($laporanInventaris, 'pdf') . '"',
            ]);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with('error', 'Gagal membuat dokumen PDF laporan inventaris. Silakan coba kembali.');
        }
    }

    public function excel(LaporanInventaris $laporanInventaris): StreamedResponse|RedirectResponse
    {
        try {
            $dataLaporan = $this->reportService->siapkanDataLaporan($laporanInventaris);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with('error', 'Gagal menyiapkan data Excel laporan inventaris. Silakan coba kembali.');
        }

        $escape = static function (mixed $value): string {
            $value = (string) ($value ?? '-');
            if (preg_match('/^\s*[=+@-]/u', $value) === 1 && $value !== '-') {
                $value = "'" . $value;
            }

            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        return response()->streamDownload(function () use ($dataLaporan, $escape): void {
            echo "\xEF\xBB\xBF";
            ?>
            <!DOCTYPE html>
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head>
              <meta charset="UTF-8">
              <style>
                body { font-family: Arial, sans-serif; color: #172b21; font-size: 10pt; }
                table { border-collapse: collapse; width: 100%; margin-bottom: 16px; }
                th, td { border: 1px solid #9ab5a5; padding: 6px 8px; vertical-align: top; mso-number-format: "\\@"; }
                th { background: #eaf4ee; font-weight: bold; text-align: left; }
                .title { font-size: 15pt; font-weight: bold; border: 0; padding: 4px 0; }
                .subtitle { font-size: 10pt; color: #475569; border: 0; padding: 0 0 10px 0; }
                .section-title { background: #d9eadf; font-weight: bold; font-size: 10.5pt; }
                .label { font-weight: bold; width: 170px; background: #f5f8f6; }
                .bold { font-weight: bold; }
                .sign-box { height: 72px; vertical-align: top; }
              </style>
            </head>
            <body>
              <table>
                <tr><td colspan="4" class="title"><?= $escape($dataLaporan['title']) ?></td></tr>
                <tr><td colspan="4" class="subtitle"><?= $escape($dataLaporan['subtitle']) ?></td></tr>
                <?php foreach ($dataLaporan['meta'] as $index => [$leftLabel, $leftValue, $rightLabel, $rightValue]): ?>
                  <tr>
                    <td class="label"><?= $escape($leftLabel) ?></td>
                    <td class="<?= $index === 0 ? 'bold' : '' ?>"><?= $escape($leftValue) ?></td>
                    <td class="label"><?= $escape($rightLabel) ?></td>
                    <td class="<?= $index === 0 ? 'bold' : '' ?>"><?= $escape($rightValue) ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>

              <?php foreach ($dataLaporan['sections'] as $section): ?>
                <?php
                $columns = $section['columns'];
                $rows = $section['rows'] !== [] ? $section['rows'] : [$section['empty_row']];
                ?>
                <table>
                  <thead>
                    <tr><th colspan="<?= count($columns) ?>" class="section-title"><?= $escape($section['title']) ?></th></tr>
                    <tr>
                      <?php foreach ($columns as $column): ?>
                        <th><?= $escape($column[0]) ?></th>
                      <?php endforeach; ?>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($rows as $row): ?>
                      <tr>
                        <?php foreach ($columns as $colIndex => $column): ?>
                          <td class="<?= ! empty($column[2]) ? 'bold' : '' ?>"><?= $escape($row[$colIndex] ?? '-') ?></td>
                        <?php endforeach; ?>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              <?php endforeach; ?>

              <table>
                <tr>
                  <td colspan="2" class="sign-box">
                    <div class="bold">Disusun oleh: Admin Laboratorium</div>
                    <br /><br />
                    <div class="bold"><?= $escape($dataLaporan['admin_name']) ?></div>
                  </td>
                  <td colspan="2" class="sign-box">
                    <div class="bold">Diperiksa oleh: Kepala Laboratorium</div>
                    <br /><br />
                    <div class="bold"><?= $escape($dataLaporan['kalab_name']) ?></div>
                  </td>
                </tr>
              </table>
            </body>
            </html>
            <?php
        }, $this->namaFile($laporanInventaris, 'xls'), [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $dataLaporan
     */
    private function buatPdf(LaporanInventaris $laporan, array $dataLaporan): string
    {
        $plain = static function (mixed $value): string {
            $value = str_replace(
                [' · ', '·', '×', '–', '—', 'Ø', 'ø'],
                [' | ', ' | ', 'x', '-', '-', 'Dia ', 'Dia '],
                (string) ($value ?? '-')
            );
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            $cleaned = trim((string) preg_replace('/\s{2,}/', ' ', (string) preg_replace('/[^\x20-\x7E]/', '', $ascii === false ? $value : $ascii)));

            return $cleaned !== '' ? $cleaned : '-';
        };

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

        $drawText((string) $dataLaporan['title'], $margin, $cursor - 12, 13, true);
        $drawText((string) $dataLaporan['subtitle'], $margin, $cursor - 26, 9, false);
        $drawRect($margin, $cursor - 32, $contentWidth, 0.8, 1.0);
        $cursor -= 40;

        $metaHeight = 60;
        $drawRect($margin, $cursor - $metaHeight, $contentWidth, $metaHeight);
        foreach ($dataLaporan['meta'] as $index => [$leftLabel, $leftValue, $rightLabel, $rightValue]) {
            $rowY = $cursor - 14 - ($index * 13);
            $drawText($leftLabel . ': ' . $leftValue, $margin + 10, $rowY, 7.8, $index === 0);
            $drawText($rightLabel . ': ' . $rightValue, $margin + 365, $rowY, 7.8, $index === 0);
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

        foreach ($dataLaporan['sections'] as $section) {
            $sectionTitle = $section['title'];
            $columns = $section['columns'];
            $rows = $section['rows'] !== [] ? $section['rows'] : [$section['empty_row']];

            if ($cursor < 74) {
                $startPage();
            }

            $drawRect($margin, $cursor - 17, $contentWidth, 17, 0.8);
            $drawText($sectionTitle, $margin + 6, $cursor - 12, 8.2, true);
            $cursor -= 17;
            $drawTableHeader($columns);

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

        if ($cursor - 58 < 42) {
            $startPage();
        }
        $signatureWidth = $contentWidth / 2;
        $drawRect($margin, $cursor - 58, $contentWidth, 58, 0.7);
        $drawText('Disusun oleh: Admin Laboratorium', $margin + 14, $cursor - 16, 8, true);
        $drawText((string) $dataLaporan['admin_name'], $margin + 14, $cursor - 46, 8, true);
        $drawText('Diperiksa oleh: Kepala Laboratorium', $margin + $signatureWidth + 14, $cursor - 16, 8, true);
        $drawText((string) $dataLaporan['kalab_name'], $margin + $signatureWidth + 14, $cursor - 46, 8, true);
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
            $footer = $escapeText($plain($laporan->nomor_dokumen) . ' | Lab Permesinan | Halaman ' . ($pageIndex + 1) . ' dari ' . count($pages));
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

        return trim((string) $nomor, '-') . '.' . $ekstensi;
    }
}
