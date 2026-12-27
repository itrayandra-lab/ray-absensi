<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Impor absensi dari export Mekari (sheet "Export Attendance").
 *
 * Hanya baris dengan Check In yang menjadi data absensi. Baris tanpa Check In (libur, cuti, izin, sakit, dinas)
 * dilewati karena itu pengajuan, bukan absen. Data impor langsung berstatus approved karena berasal dari
 * sistem lain yang sudah final.
 *
 * Excel adalah data utama: jika absensi sudah ada di Humora, jam dari Excel menimpanya. Kolom yang kosong
 * di Excel (mis. Check Out) tidak menimpa, jadi data Humora tetap dipakai. Foto, lokasi, dan cabang Humora dipertahankan.
 */
class AttendanceImportService
{
    public const NOTE = 'Impor Mekari';

    /** @return array{total: int, to_import: int, imported: int, to_update: int, updated: int, unchanged: int, changes: list<array<string, string>>, skipped_no_checkin: array<string, int>, failed: list<array{row: int, employee: string, date: string, reason: string}>, dry_run: bool, from: ?string, to: ?string} */
    /**
     * @param array<string, string> $map Employee ID di Excel => employee_code di Humora, untuk ID yang berbeda
     * @param bool $fillOnly true: data Humora yang sudah terisi tidak diubah, Excel hanya mengisi yang kosong (hari belum ada, jam masuk/pulang kosong)
     */
    public function run(string $path, bool $dryRun, array $map = [], bool $fillOnly = false): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $header = array_map(fn ($h) => trim((string) $h), array_shift($rows));
        // Header template Bahasa Indonesia diterjemahkan ke nama kolom internal (Inggris),
        // supaya file template dan export Mekari/Talenta sama-sama bisa diimpor.
        $aliases = [
            'ID Karyawan*' => 'Employee ID*', 'Nama Lengkap' => 'Full Name', 'Tanggal*' => 'Date*',
            'Kode Shift' => 'Shift Code', 'Label Shift' => 'Shift Label',
            'Jadwal Masuk' => 'Schedule In', 'Jadwal Pulang' => 'Schedule Out',
            'Kode Kehadiran' => 'Attendance Code', 'Jam Masuk' => 'Check In', 'Jam Pulang' => 'Check Out',
            'Jam Mulai Lembur' => 'Overtime Check In', 'Jam Selesai Lembur' => 'Overtime Check Out',
            'Lembur Sebelum Jadwal' => 'Overtime Before', 'Lembur Sesudah Jadwal' => 'Overtime After',
        ];
        $header = array_map(fn ($h) => $aliases[$h] ?? $h, $header);
        $col = fn (string $name) => array_search($name, $header, true);
        foreach (['Employee ID*', 'Date*', 'Schedule In', 'Check In', 'Check Out', 'Attendance Code'] as $required) {
            if ($col($required) === false) {
                throw new \RuntimeException("Kolom '{$required}' tidak ada di file. Gunakan template impor (header Bahasa Indonesia) atau export attendance Mekari.");
            }
        }

        $codes = collect($rows)->pluck($col('Employee ID*'))->map(fn ($c) => trim((string) $c))->unique()->all();
        $lookup = fn (string $code) => $map[$code] ?? $code;
        $employees = Employee::with(['workSchedule', 'branch', 'permittedBranches'])->whereIn('employee_code', array_map($lookup, $codes))->get()->keyBy('employee_code');
        $existing = Attendance::whereIn('employee_id', $employees->pluck('id'))->get()
            ->mapWithKeys(fn ($a) => [$a->employee_id.'|'.$a->work_date->toDateString() => $a]);

        $report = ['total' => count($rows), 'to_import' => 0, 'imported' => 0, 'to_update' => 0, 'updated' => 0, 'unchanged' => 0, 'changes' => [], 'skipped_no_checkin' => [], 'failed' => [], 'dry_run' => $dryRun, 'from' => null, 'to' => null];
        $records = [];
        $updates = [];
        $seen = [];

        $val = function ($row, string $name) use ($col) {
            $c = $col($name);

            return $c === false ? '' : trim((string) ($row[$c] ?? ''));
        };

        foreach ($rows as $i => $row) {
            $line = $i + 2; // baris di Excel (header = 1)
            $code = trim((string) $row[$col('Employee ID*')]);
            $date = trim((string) $row[$col('Date*')]);
            $in = trim((string) $row[$col('Check In')]);
            $out = trim((string) $row[$col('Check Out')]);
            $fail = function (string $reason) use (&$report, $line, $code, $row, $header, $date) {
                $report['failed'][] = ['row' => $line, 'employee' => $code.' '.($row[array_search('Full Name', $header, true)] ?? ''), 'date' => $date, 'reason' => $reason];
            };

            // Baris kosong di Excel (mis. sisa baris format) dilewati tanpa dicatat gagal
            $filled = array_map(fn ($v) => trim((string) $v), $row);
            if (implode('', $filled) === '') {
                continue;
            }
            if ($code === '') {
                $fail('Employee ID* wajib diisi');
                continue;
            }
            $normalizedDate = self::normalizeDate($date);
            if ($normalizedDate === null) {
                $fail("Date* tidak dikenali ('{$date}'), format wajib YYYY-MM-DD");
                continue;
            }
            $date = $normalizedDate;

            // Kolom jam pada baris template: kalau diisi, formatnya wajib HH:MM (24 jam)
            $schedIn = $val($row, 'Schedule In');
            $schedOut = $val($row, 'Schedule Out');
            $otIn = $val($row, 'Overtime Check In');
            $otOut = $val($row, 'Overtime Check Out');
            $badTime = null;
            foreach (['Schedule In' => $schedIn, 'Schedule Out' => $schedOut, 'Check In' => $in, 'Check Out' => $out, 'Overtime Check In' => $otIn, 'Overtime Check Out' => $otOut] as $name => $value) {
                if ($value !== '' && self::normalizeTime($value) === null) {
                    $badTime = "Kolom {$name} format jam tidak dikenali ('{$value}'), format wajib HH:MM";
                    break;
                }
            }
            if ($badTime) {
                $fail($badTime);
                continue;
            }
            if (($otIn === '') xor ($otOut === '')) {
                $fail('Overtime Check In dan Overtime Check Out harus diisi berpasangan');
                continue;
            }
            $badOvertime = null;
            foreach (['Overtime Before', 'Overtime After'] as $name) {
                $value = $val($row, $name);
                if ($value !== '' && (! is_numeric(str_replace(',', '.', $value)) || (float) str_replace(',', '.', $value) < 0)) {
                    $badOvertime = "Kolom {$name} harus angka >= 0 ('{$value}')";
                    break;
                }
            }
            if ($badOvertime) {
                $fail($badOvertime);
                continue;
            }
            if ($in !== '') {
                $in = self::normalizeTime($in);
            }
            if ($out !== '') {
                $out = self::normalizeTime($out);
            }
            $schedIn = $schedIn !== '' ? self::normalizeTime($schedIn) : '';

            if ($in === '') {
                $kode = trim((string) $row[$col('Attendance Code')]);
                $reason = match (true) {
                    $kode === '' => 'Libur atau tidak ada data absen',
                    $kode === 'H' => 'Kode H (hadir) tetapi tanpa jam masuk',
                    default => "Cuti/izin/sakit/dinas ({$kode})",
                };
                $report['skipped_no_checkin'][$reason] = ($report['skipped_no_checkin'][$reason] ?? 0) + 1;
                continue;
            }

            $employee = $employees->get($lookup($code));
            if (! $employee) {
                $fail('Karyawan dengan Employee ID tersebut belum ada di sistem'.(isset($map[$code]) ? " (dipetakan ke {$map[$code]})" : ''));
                continue;
            }
            $branch = $employee->homeBranch();
            if (! $branch) {
                $fail('Karyawan belum punya cabang absen');
                continue;
            }
            $key = $employee->id.'|'.$date;
            if (isset($seen[$key])) {
                $fail('Duplikat: karyawan dan tanggal yang sama muncul lebih dari sekali di file');
                continue;
            }
            $seen[$key] = true;

            $checkIn = Carbon::parse("{$date} {$in}");
            $checkOut = $out !== '' ? Carbon::parse("{$date} {$out}") : null;
            if ($checkOut && $checkOut->lt($checkIn)) {
                $checkOut->addDay(); // shift malam melewati tengah malam
            }
            $scheduleIn = $schedIn;
            $tolerance = $employee->workSchedule?->late_tolerance_minutes ?? 0;
            $late = preg_match('/^\d{1,2}:\d{2}$/', $scheduleIn) && $scheduleIn !== '00:00'
                && $checkIn->gt(Carbon::parse("{$date} {$scheduleIn}")->addMinutes($tolerance));

            $status = $late ? Attendance::STATUS_LATE : Attendance::STATUS_ON_TIME;
            $report['from'] = min($report['from'] ?? $date, $date);
            $report['to'] = max($report['to'] ?? $date, $date);

            if ($current = $existing->get($key)) {
                // Excel menang; kolom kosong di Excel mengikuti data Humora
                if ($fillOnly) {
                    if ($current->check_in_at) {
                        $status = $current->status;
                    }
                    $checkIn = $current->check_in_at ?? $checkIn;
                    $finalOut = $current->check_out_at ?? $checkOut;
                } else {
                    $finalOut = $checkOut ?? $current->check_out_at;
                }
                $new = ['check_in_at' => $checkIn, 'check_out_at' => $finalOut, 'status' => $status, 'flag_missing_checkout' => $finalOut === null];
                // Excel hanya menyimpan menit, Humora menyimpan detik: bandingkan per menit supaya detik asli tidak hilang
                $minute = fn (?Carbon $t) => $t?->format('Y-m-d H:i');
                $same = $minute($current->check_in_at) === $minute($checkIn) && $minute($current->check_out_at) === $minute($finalOut);
                if ($same) {
                    $report['unchanged']++;
                } else {
                    $updates[] = [$current, $new + ['approval_status' => Attendance::APPROVAL_APPROVED, 'approval_note' => self::NOTE, 'edited_at' => now(), 'edit_reason' => self::NOTE]];
                    $report['changes'][] = [
                        'employee' => $code.' '.($row[array_search('Full Name', $header, true)] ?? ''), 'date' => $date,
                        'humora' => ($current->check_in_at?->format('H:i') ?? '-').' - '.($current->check_out_at?->format('H:i') ?? '-'),
                        'excel' => $checkIn->format('H:i').' - '.($finalOut?->format('H:i') ?? '-'),
                    ];
                }
                continue;
            }

            $records[] = [
                'employee_id' => $employee->id, 'branch_id' => $branch->id, 'work_date' => $date,
                'check_in_at' => $checkIn, 'check_out_at' => $checkOut,
                'status' => $status,
                'flag_missing_checkout' => $checkOut === null,
                'approval_status' => Attendance::APPROVAL_APPROVED, 'approval_note' => self::NOTE,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }

        $report['to_import'] = count($records);
        $report['to_update'] = count($updates);
        if (! $dryRun) {
            DB::transaction(function () use ($records, $updates) {
                collect($records)->chunk(200)->each(fn ($chunk) => Attendance::insert($chunk->all()));
                foreach ($updates as [$attendance, $attributes]) {
                    $attendance->update($attributes);
                }
            });
            $report['imported'] = count($records);
            $report['updated'] = count($updates);
        }

        return $report;
    }

    /** Tanggal baris template: YYYY-MM-DD (utama) atau DD/MM/YYYY. Return 'Y-m-d' atau null jika tidak valid. */
    private static function normalizeDate(string $value): ?string
    {
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($parsed !== false && $parsed->format($format) === $value) {
                return $parsed->format('Y-m-d');
            }
            // DD/MM/YYYY dari Excel kadang tanpa nol di depan (1/12/2026)
            if ($format === 'd/m/Y' && preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }
        }

        return null;
    }

    /** Jam baris template: HH:MM 24 jam (detik Excel H:i:s diterima, dipotong ke menit). Return 'HH:MM' atau null. */
    private static function normalizeTime(string $value): ?string
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m)) {
            return null;
        }
        [$h, $i] = [(int) $m[1], (int) $m[2]];

        return ($h <= 23 && $i <= 59) ? sprintf('%02d:%02d', $h, $i) : null;
    }
}
