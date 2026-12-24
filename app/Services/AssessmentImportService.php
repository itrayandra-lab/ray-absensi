<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Throwable;

/**
 * Impor link assessment (profil individu) dari Excel.
 *
 * Kolom Excel: No | ID Karyawan | Nama | Nilai | Link PDF | Keterangan   (header baris pertama)
 * Kolom Nilai dan Keterangan boleh tidak ada/kosong — file lama (tanpa keduanya) tetap bisa diimpor.
 * Nilai per baris dari Excel; keterangan per baris, atau dari form bila baris kosong.
 * ID Karyawan dicocokkan ke employees.employee_code.
 * Aman dijalankan ulang: pasangan (employee_id, link) yang sama diperbarui, tidak dibuat duplikat.
 * Baris yang tidak bisa diimpor dilaporkan sebagai warning, tidak menggagalkan seluruh impor.
 */
class AssessmentImportService
{
    public const DEFAULT_TITLE = 'Profil Individu';

    /** @var array<string, mixed> */
    private array $report = [
        'imported' => 0,
        'updated' => 0,
        'skipped' => 0,
        'warnings' => [],
    ];

    /**
     * @return array<string, mixed>
     */
    public function run(string $path, bool $commit, ?int $userId = null, string $title = self::DEFAULT_TITLE, ?string $notes = null): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $header = $this->headerIndexes(array_shift($rows) ?? []);

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $this->importRow($row, $header, $userId, $title, $notes);
            }
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $commit ? DB::commit() : DB::rollBack();

        return $this->report + ['committed' => $commit];
    }

    /**
     * Analisis file untuk preview sebelum impor: status tiap baris tanpa menulis apa pun.
     * Status: ready (baru), update (sudah ada di sistem), duplicate (duplikat dalam file), skip (bermasalah).
     *
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int>}
     */
    public function analyze(string $path): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $header = $this->headerIndexes(array_shift($rows) ?? []);

        $analyzed = [];
        $summary = ['total' => 0, 'ready' => 0, 'update' => 0, 'duplicate' => 0, 'skip' => 0];
        $seen = [];

        foreach ($rows as $index => $row) {
            $code = trim((string) ($row[$header['code']] ?? ''));
            if (preg_match('/^(\d+)\.0$/', $code, $m)) {
                $code = $m[1];
            }
            $name = trim((string) ($row[$header['name']] ?? ''));
            $link = trim((string) ($row[$header['link']] ?? ''));
            $score = ($header['score'] ?? null) !== null ? trim((string) ($row[$header['score']] ?? '')) : '';
            $notes = ($header['notes'] ?? null) !== null ? trim((string) ($row[$header['notes']] ?? '')) : '';

            if ($code === '' && $name === '' && $link === '') {
                continue;
            }

            $item = [
                'no' => trim((string) ($row[0] ?? '')) !== '' ? trim((string) $row[0]) : $index + 1,
                'code' => $code,
                'name' => $name,
                'employee_name' => null,
                'score' => $score,
                'link' => $link,
                'notes' => $notes,
                'status' => 'ready',
                'message' => 'Siap diimpor.',
            ];

            if ($code === '' || $link === '') {
                $item['status'] = 'skip';
                $item['message'] = 'ID karyawan atau link kosong.';
            } elseif (! filter_var($link, FILTER_VALIDATE_URL)) {
                $item['status'] = 'skip';
                $item['message'] = 'Link tidak valid.';
            } elseif ($score !== '' && (! is_numeric(str_replace(',', '.', $score)) || (float) str_replace(',', '.', $score) < 0 || (float) str_replace(',', '.', $score) > 9999.99)) {
                $item['status'] = 'skip';
                $item['message'] = "Nilai tidak valid: '{$score}'.";
            } else {
                $employee = Employee::where('employee_code', $code)->first();
                if (! $employee) {
                    $item['status'] = 'skip';
                    $item['message'] = 'Karyawan tidak ditemukan di sistem.';
                } else {
                    $item['employee_name'] = $employee->name;
                    $key = $employee->id.'|'.$link;
                    if (isset($seen[$key])) {
                        $item['status'] = 'duplicate';
                        $item['message'] = 'Duplikat dalam file (karyawan + link yang sama dengan baris sebelumnya).';
                    } else {
                        $seen[$key] = true;
                        if (Assessment::where('employee_id', $employee->id)->where('link', $link)->exists()) {
                            $item['status'] = 'update';
                            $item['message'] = 'Sudah ada di sistem — akan diperbarui.';
                        }
                    }
                    if ($name !== '' && mb_strtolower($name) !== mb_strtolower($employee->name)) {
                        $item['message'] .= " Nama di Excel berbeda dengan nama di sistem ({$employee->name}).";
                    }
                }
            }

            $summary['total']++;
            $summary[$item['status']]++;
            $analyzed[] = $item;
        }

        return ['rows' => $analyzed, 'summary' => $summary];
    }

    /** @param list<string> $headers */
    private function headerIndexes(array $headers): array
    {
        $normalized = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $headers);
        $find = function (array $aliases, $fallback) use ($normalized) {
            foreach ($aliases as $alias) {
                $pos = array_search($alias, $normalized, true);
                if ($pos !== false) {
                    return $pos;
                }
            }

            return $fallback;
        };

        return [
            'code' => $find(['id karyawan', 'employee id', 'employee_code', 'id'], 1),
            'name' => $find(['nama', 'name', 'full name'], 2),
            'link' => $find(['link pdf', 'link', 'url'], 3),
            'score' => $find(['nilai', 'score'], null),
            'notes' => $find(['keterangan', 'notes', 'catatan'], null),
        ];
    }

    private function importRow(array $row, array $header, ?int $userId, string $title, ?string $notes = null): void
    {
        $code = trim((string) ($row[$header['code']] ?? ''));
        $name = trim((string) ($row[$header['name']] ?? ''));
        // Nilai numerik dari Excel bisa terbaca "1803.0" — samakan dengan employee_code utuh.
        if (preg_match('/^(\d+)\.0$/', $code, $m)) {
            $code = $m[1];
        }
        $link = trim((string) ($row[$header['link']] ?? ''));

        if ($code === '' && $name === '' && $link === '') {
            return; // baris kosong di akhir sheet
        }
        if ($code === '' || $link === '') {
            $this->skip("ID karyawan atau link kosong: '{$code}' '{$name}'.");
            return;
        }
        if (! filter_var($link, FILTER_VALIDATE_URL)) {
            $this->skip("{$code} {$name}: link tidak valid '{$link}'.");
            return;
        }

        $employee = Employee::where('employee_code', $code)->first();
        if (! $employee) {
            $this->skip("{$code} {$name}: karyawan tidak ditemukan (employee_code={$code}).");
            return;
        }

        // Nilai per baris dari Excel (kolom boleh kosong = null). Desimal koma dinormalkan.
        $hasScoreColumn = ($header['score'] ?? null) !== null;
        $scoreRaw = $hasScoreColumn ? trim((string) ($row[$header['score']] ?? '')) : '';
        $score = null;
        if ($scoreRaw !== '') {
            $scoreRaw = str_replace(',', '.', $scoreRaw);
            if (! is_numeric($scoreRaw) || (float) $scoreRaw < 0 || (float) $scoreRaw > 9999.99) {
                $this->skip("{$code} {$name}: nilai tidak valid '{$scoreRaw}'.");
                return;
            }
            $score = $scoreRaw;
        }

        // Keterangan per baris dari Excel; bila kosong pakai keterangan global dari form.
        $rowNotes = ($header['notes'] ?? null) !== null ? trim((string) ($row[$header['notes']] ?? '')) : '';
        $resolvedNotes = $rowNotes !== '' ? $rowNotes : (trim((string) $notes) !== '' ? trim((string) $notes) : null);

        $assessment = Assessment::firstOrNew([
            'employee_id' => $employee->id,
            'link' => $link,
        ]);
        $assessment->fill([
            'title' => $title,
            'score' => $hasScoreColumn ? $score : $assessment->score,
            'created_by' => $assessment->exists ? $assessment->created_by : $userId,
            'notes' => $resolvedNotes ?: $assessment->notes,
        ])->save();

        $assessment->wasRecentlyCreated ? $this->report['imported']++ : $this->report['updated']++;
    }

    /** Buat file template Excel lengkap di $path. Mengembalikan $path yang sama. */
    public static function writeTemplate(string $path): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Assessment');
        $sheet->fromArray([
            ['No', 'ID Karyawan', 'Nama', 'Nilai', 'Link PDF', 'Keterangan'],
            [1, '1803', 'CONTOH: Nama Karyawan', 85.5, 'https://drive.google.com/file/d/contoh/view?usp=sharing', 'Contoh keterangan'],
            [2, '15021', 'CONTOH: Nama Lain', null, 'https://drive.google.com/file/d/contoh2/view?usp=sharing', null],
        ]);

        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        foreach (['A' => 6, 'B' => 14, 'C' => 28, 'D' => 10, 'E' => 55, 'F' => 30] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        (new XlsxWriter($spreadsheet))->save($path);

        return $path;
    }

    private function skip(string $message): void
    {
        $this->report['skipped']++;
        $this->report['warnings'][] = $message;
    }
}
