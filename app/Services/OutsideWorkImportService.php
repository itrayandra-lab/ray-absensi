<?php

namespace App\Services;

use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Impor pengajuan di luar jam kerja (dinas, izin/cuti/sakit, lembur) dari template Excel.
 * Data impor langsung berstatus approved karena berasal dari data final sistem lain;
 * SPL lembur diterbitkan otomatis seperti persetujuan lembur biasa.
 * Validasi dilakukan per baris sesuai kolom template; baris gagal tidak diimpor, baris lain tetap jalan.
 */
class OutsideWorkImportService
{
    public const NOTE = 'Impor Rekap Diluar Jam Kerja';

    /** Nilai Jenis di Excel => [jenis internal, sub-jenis leave bila ada] */
    private const TYPES = [
        'dinas' => ['trip', null], 'dlk' => ['trip', null], 'trip' => ['trip', null],
        'cuti' => ['leave', 'cuti'], 'ct' => ['leave', 'cuti'],
        'izin' => ['leave', 'izin'],
        'sakit' => ['leave', 'sakit'],
        'lembur' => ['overtime', null], 'overtime' => ['overtime', null], 'ot' => ['overtime', null],
    ];

    /**
     * @return array{total: int, to_import: int, imported: int, trips: int, leaves: int, overtimes: int, failed: list<array{row: int, employee: string, date: string, reason: string}>, dry_run: bool, from: ?string, to: ?string}
     */
    public function run(string $path, bool $dryRun, User $actor, ?int $branchScope = null): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $header = array_map(fn ($h) => trim((string) $h), array_shift($rows));
        // Header Indonesia (template) dan Inggris diterima dua-duanya
        $aliases = [
            'ID Karyawan*' => 'Employee ID*', 'Nama Lengkap' => 'Full Name',
            'Jenis*' => 'Type*', 'Tanggal Mulai*' => 'Start Date*', 'Tanggal Selesai' => 'End Date',
            'Tujuan' => 'Destination', 'Jam Mulai' => 'Start Time', 'Jam Selesai' => 'End Time', 'Alasan' => 'Reason',
        ];
        $header = array_map(fn ($h) => $aliases[$h] ?? $h, $header);
        $col = fn (string $name) => array_search($name, $header, true);
        foreach (['Employee ID*', 'Type*', 'Start Date*'] as $required) {
            if ($col($required) === false) {
                throw new \RuntimeException("Kolom '{$required}' tidak ada di file. Gunakan template impor Rekap Diluar Jam Kerja.");
            }
        }
        $val = function ($row, string $name) use ($col) {
            $c = $col($name);

            return $c === false ? '' : trim((string) ($row[$c] ?? ''));
        };

        $codes = collect($rows)->pluck($col('Employee ID*'))->map(fn ($c) => trim((string) $c))->filter()->unique()->all();
        $employees = Employee::whereIn('employee_code', $codes)->get()->keyBy('employee_code');

        $report = ['total' => 0, 'to_import' => 0, 'imported' => 0, 'trips' => 0, 'leaves' => 0, 'overtimes' => 0, 'failed' => [], 'dry_run' => $dryRun, 'from' => null, 'to' => null];
        $trips = [];
        $leaves = [];
        $overtimes = [];
        $seen = [];
        $pendingCuti = [];
        $leaveBalance = app(LeaveBalanceService::class);
        $now = now();
        $review = ['status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_note' => self::NOTE, 'reviewed_at' => $now];

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            if (implode('', array_map(fn ($v) => trim((string) $v), $row)) === '') {
                continue; // baris kosong dilewati
            }
            $report['total']++;

            $code = $val($row, 'Employee ID*');
            $typeRaw = $val($row, 'Type*');
            $startRaw = $val($row, 'Start Date*');
            $fail = function (string $reason) use (&$report, $line, $code, $row, $header, $startRaw) {
                $report['failed'][] = ['row' => $line, 'employee' => trim($code.' '.($row[array_search('Full Name', $header, true)] ?? '')), 'date' => $startRaw, 'reason' => $reason];
            };

            if ($code === '') {
                $fail('ID Karyawan* wajib diisi');
                continue;
            }
            $employee = $employees->get($code);
            if (! $employee) {
                $fail('Karyawan dengan ID tersebut belum ada di sistem');
                continue;
            }
            if ($branchScope && ! $employee->allowedBranches()->contains('id', $branchScope)) {
                $fail('Karyawan di luar cabang Anda');
                continue;
            }
            [$kind, $leaveType] = self::TYPES[strtolower($typeRaw)] ?? [null, null];
            if ($kind === null) {
                $fail("Jenis tidak dikenali ('{$typeRaw}'), isi: Dinas, Cuti, Izin, Sakit, atau Lembur");
                continue;
            }
            $start = self::normalizeDate($startRaw);
            if ($start === null) {
                $fail("Tanggal Mulai* tidak dikenali ('{$startRaw}'), format wajib YYYY-MM-DD");
                continue;
            }
            $endRaw = $val($row, 'End Date');
            $end = $endRaw === '' ? $start : self::normalizeDate($endRaw);
            if ($end === null) {
                $fail("Tanggal Selesai tidak dikenali ('{$endRaw}'), format wajib YYYY-MM-DD");
                continue;
            }
            if ($end < $start) {
                $fail('Tanggal Selesai sebelum Tanggal Mulai');
                continue;
            }
            $reason = $val($row, 'Reason');
            $key = $employee->id.'|'.$kind.($leaveType ? '|'.$leaveType : '')."|{$start}|{$end}";
            if (isset($seen[$key])) {
                $fail('Duplikat: pengajuan yang sama muncul lebih dari sekali di file');
                continue;
            }

            if ($kind === 'trip') {
                $destination = $val($row, 'Destination');
                if ($destination === '') {
                    $fail('Tujuan wajib diisi untuk Jenis Dinas');
                    continue;
                }
                if (BusinessTrip::where('employee_id', $employee->id)->whereDate('start_date', $start)->whereDate('end_date', $end)->exists()) {
                    $fail('Duplikat: dinas dengan tanggal yang sama sudah ada di sistem');
                    continue;
                }
                $seen[$key] = true;
                $trips[] = ['employee_id' => $employee->id, 'start_date' => $start, 'end_date' => $end, 'destination' => $destination, 'reason' => $reason ?: null,
                    ...$review, 'created_at' => $now, 'updated_at' => $now];
            } elseif ($kind === 'leave') {
                if (LeaveRequest::where('employee_id', $employee->id)->where('type', $leaveType)->whereDate('start_date', $start)->whereDate('end_date', $end)->exists()) {
                    $fail('Duplikat: pengajuan dengan tanggal yang sama sudah ada di sistem');
                    continue;
                }
                if ($leaveType === 'cuti') {
                    $requested = $leaveBalance->countDays($employee, Carbon::parse($start), Carbon::parse($end));
                    $pendingKey = $employee->id.'|'.Carbon::parse($start)->year;
                    $remaining = $leaveBalance->remaining($employee, Carbon::parse($start)->year) - ($pendingCuti[$pendingKey] ?? 0);
                    if ($requested > $remaining) {
                        $fail("Sisa cuti tidak cukup ({$remaining} hari, pengajuan ini {$requested} hari kerja)");
                        continue;
                    }
                    $pendingCuti[$pendingKey] = ($pendingCuti[$pendingKey] ?? 0) + $requested;
                }
                $seen[$key] = true;
                $leaves[] = ['employee_id' => $employee->id, 'type' => $leaveType, 'start_date' => $start, 'end_date' => $end, 'reason' => $reason ?: null,
                    ...$review, 'created_at' => $now, 'updated_at' => $now];
            } else { // overtime
                if ($end !== $start) {
                    $fail('Lembur satu baris hanya untuk satu tanggal (Tanggal Selesai harus sama dengan Tanggal Mulai)');
                    continue;
                }
                $otStart = self::normalizeTime($val($row, 'Start Time'));
                $otEnd = self::normalizeTime($val($row, 'End Time'));
                if ($val($row, 'Start Time') === '' || $otStart === null) {
                    $fail("Jam Mulai wajib format HH:MM untuk Jenis Lembur ('{$val($row, 'Start Time')}')");
                    continue;
                }
                if ($val($row, 'End Time') === '' || $otEnd === null) {
                    $fail("Jam Selesai wajib format HH:MM untuk Jenis Lembur ('{$val($row, 'End Time')}')");
                    continue;
                }
                if ($otEnd <= $otStart) {
                    $fail('Jam Selesai harus setelah Jam Mulai (lembur melewati tengah malam belum didukung)');
                    continue;
                }
                $overtimeKey = $key.'|'.$otStart;
                if (isset($seen[$overtimeKey]) || OvertimeRequest::where('employee_id', $employee->id)->whereDate('work_date', $start)->where('start_time', $otStart)->exists()) {
                    $fail('Duplikat: lembur pada tanggal dan jam yang sama sudah ada');
                    continue;
                }
                $seen[$key] = $seen[$overtimeKey] = true;
                $minutes = ((int) substr($otEnd, 0, 2) * 60 + (int) substr($otEnd, 3, 2)) - ((int) substr($otStart, 0, 2) * 60 + (int) substr($otStart, 3, 2));
                $overtimes[] = ['employee_id' => $employee->id, 'work_date' => $start, 'start_time' => $otStart, 'end_time' => $otEnd,
                    'hours' => round($minutes / 60, 2), 'reason' => $reason ?: self::NOTE,
                    ...$review, 'spl_number' => $this->nextSplNumber($now, count($overtimes)), 'created_at' => $now, 'updated_at' => $now];
            }

            $report['from'] = min($report['from'] ?? $start, $start);
            $report['to'] = max($report['to'] ?? $end, $end);
        }

        $report['trips'] = count($trips);
        $report['leaves'] = count($leaves);
        $report['overtimes'] = count($overtimes);
        $report['to_import'] = $report['trips'] + $report['leaves'] + $report['overtimes'];

        if (! $dryRun) {
            DB::transaction(function () use ($trips, $leaves, $overtimes) {
                collect($trips)->each(fn ($r) => BusinessTrip::create($r));
                collect($leaves)->each(fn ($r) => LeaveRequest::create($r));
                collect($overtimes)->each(fn ($r) => OvertimeRequest::create($r));
            });
            $report['imported'] = $report['to_import'];
        }

        return $report;
    }

    /** Nomor SPL sama seperti SubmissionService: urut 2 digit reset tiap bulan, format NN/SPL/bulan romawi/tahun. */
    private function nextSplNumber(Carbon $date, int $alreadyInFile = 0): string
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$date->month - 1];
        $suffix = '/SPL/'.$roman.'/'.$date->year;
        $count = OvertimeRequest::where('spl_number', 'like', '%'.$suffix)->count() + $alreadyInFile;

        return str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT).$suffix;
    }

    /** Tanggal baris: YYYY-MM-DD (utama) atau DD/MM/YYYY. Return 'Y-m-d' atau null. */
    private static function normalizeDate(string $value): ?string
    {
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($parsed !== false && $parsed->format($format) === $value) {
                return $parsed->format('Y-m-d');
            }
            if ($format === 'd/m/Y' && preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }
        }

        return null;
    }

    /** Jam baris: HH:MM 24 jam (detik Excel diterima, dipotong ke menit). Return 'HH:MM' atau null. */
    private static function normalizeTime(string $value): ?string
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m)) {
            return null;
        }
        [$h, $i] = [(int) $m[1], (int) $m[2]];

        return ($h <= 23 && $i <= 59) ? sprintf('%02d:%02d', $h, $i) : null;
    }
}
