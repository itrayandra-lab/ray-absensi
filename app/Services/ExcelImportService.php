<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\WorkSchedule;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Impor data karyawan, divisi, dan jam kerja dari file Excel.
 *
 * Sheet `sechedule`: baris = template jam kerja, kolom = hari (Senin..Minggu), isi = "08:00 - 17:00".
 * Sheet `employee`   : Employee ID, Full Name, Email, Divisi, Company, Shift.
 *
 * Perusahaan dicocokkan dengan data yang sudah ada. Cabang tidak ada di Excel,
 * sehingga karyawan baru diimpor tanpa cabang absen (diatur HR setelahnya).
 */
class ExcelImportService
{
    private const DAY_MAP = [
        'senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, 'sabtu' => 6, 'minggu' => 7,
    ];

    /** Jabatan default untuk setiap karyawan hasil impor (bisa diubah lewat form karyawan). */
    public const DEFAULT_POSITION = 'Employee';

    /** @var array<string, mixed> */
    private array $report = [
        'schedules_created' => 0,
        'schedules_updated' => 0,
        'divisions_created' => 0,
        'positions_created' => 0,
        'employees_position_set' => 0,
        'employees_created' => 0,
        'employees_updated' => 0,
        'warnings' => [],
    ];

    /** @return array<string, mixed> */
    public function run(string $path, bool $commit): array
    {
        $spreadsheet = IOFactory::load($path);

        DB::beginTransaction();
        try {
            $schedules = $this->importSchedules($spreadsheet->getSheetByName('sechedule'));
            $this->importEmployees($spreadsheet->getSheetByName('employee'), $schedules);
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $commit ? DB::commit() : DB::rollBack();

        return $this->report + ['committed' => $commit];
    }

    /** @return array<string, int> nama template => id */
    private function importSchedules($sheet): array
    {
        $rows = $sheet->toArray(null, true, true, false);
        $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $rows[0] ?? []);
        $ids = [];

        foreach (array_slice($rows, 1) as $row) {
            $name = trim((string) ($row[0] ?? ''));
            if ($name === '') {
                continue;
            }

            $rules = [];
            foreach ($header as $col => $dayName) {
                $day = self::DAY_MAP[$dayName] ?? null;
                if (! $day) {
                    continue;
                }
                $hours = $this->parseHours((string) ($row[$col] ?? ''));
                if ($hours) {
                    $rules[$day] = $hours;
                }
            }

            if (! $rules) {
                $this->warn("Template '{$name}' tidak punya hari kerja, dilewati.");
                continue;
            }

            $schedule = WorkSchedule::where('name', $name)->first();
            if ($schedule) {
                $this->report['schedules_updated']++;
            } else {
                $schedule = WorkSchedule::create(['name' => $name, 'late_tolerance_minutes' => 0]);
                $this->report['schedules_created']++;
            }
            $schedule->syncDays($rules);
            $ids[$name] = $schedule->id;
        }

        return $ids;
    }

    /** @param array<string, int> $schedules */
    private function importEmployees($sheet, array $schedules): void
    {
        $rows = $sheet->toArray(null, true, true, false);
        array_shift($rows); // header
        $seen = [];
        $defaultPositionId = $this->defaultPositionId();

        foreach ($rows as $row) {
            [$code, $name, $email, $divisionName, $companyName, $shift] = array_pad(
                array_map(fn ($v) => trim((string) $v), $row), 6, ''
            );
            if ($code === '' && $name === '') {
                continue;
            }
            if ($code === '' || $name === '') {
                $this->warn("Baris dilewati, ID karyawan atau nama kosong: '{$code}' '{$name}'.");
                continue;
            }
            if (isset($seen[$code])) {
                $this->warn("ID karyawan {$code} ({$name}) duplikat di Excel, baris kedua dilewati.");
                continue;
            }
            $seen[$code] = true;

            $company = $companyName !== '' ? Company::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($companyName)])->first() : null;
            if (! $company) {
                $this->warn("ID karyawan {$code} ({$name}): perusahaan '{$companyName}' tidak ditemukan, dikosongkan.");
            }

            $division = $this->resolveDivision($divisionName);

            $scheduleId = $schedules[$shift] ?? null;
            if ($shift === '') {
                $this->warn("ID karyawan {$code} ({$name}): shift kosong.");
            } elseif (! $scheduleId) {
                $this->warn("ID karyawan {$code} ({$name}): shift '{$shift}' tidak ada di sheet jam kerja.");
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->warn("ID karyawan {$code} ({$name}): email '{$email}' tidak valid, dikosongkan.");
                $email = '';
            }

            $identity = [
                'name' => $name,
                'company_id' => $company?->id,
                'division_id' => $division?->id,
                'email' => $email !== '' ? $email : null,
            ];

            $employee = Employee::where('employee_code', $code)->first();
            if ($employee) {
                // Karyawan yang sudah ada: perbarui identitas saja, pengaturan absensi tidak diubah
                $employee->update($identity);
                if (! $employee->work_schedule_id && $scheduleId) {
                    $employee->update(['work_schedule_id' => $scheduleId]);
                }
                if (! $employee->position_id) {
                    $employee->update(['position_id' => $defaultPositionId]);
                    $this->report['employees_position_set']++;
                }
                $this->report['employees_updated']++;
            } else {
                Employee::create(array_merge($identity, [
                    'employee_code' => $code,
                    'status' => Employee::STATUS_ACTIVE,
                    'work_schedule_id' => $scheduleId,
                    'branch_id' => null,
                    'position_id' => $defaultPositionId,
                ]));
                $this->report['employees_created']++;
                $this->report['employees_position_set']++;
            }
        }
    }

    /** Jabatan default (Employee). Dibuat jika belum ada. */
    private function defaultPositionId(): int
    {
        $position = Position::firstOrCreate(
            ['name' => self::DEFAULT_POSITION],
        );
        if ($position->wasRecentlyCreated) {
            $this->report['positions_created']++;
        }

        return $position->id;
    }

    private function resolveDivision(string $name): ?Division
    {
        if ($name === '') {
            return null;
        }

        $division = Division::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->first();
        if ($division) {
            return $division;
        }

        $code = mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 6)) ?: 'DIV';
        $base = $code;
        $n = 1;
        while (Division::where('code', $code)->exists()) {
            $code = $base.(++$n);
        }

        $this->report['divisions_created']++;

        return Division::create(['code' => $code, 'name' => $name]);
    }

    /** "9:00 - 17:00" => ['start' => '09:00', 'end' => '17:00'] */
    private function parseHours(string $value): ?array
    {
        if (! preg_match('/^\s*(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})\s*$/', $value, $m)) {
            return null;
        }

        return [
            'start' => sprintf('%02d:%02d', (int) $m[1], (int) $m[2]),
            'end' => sprintf('%02d:%02d', (int) $m[3], (int) $m[4]),
        ];
    }

    private function warn(string $message): void
    {
        $this->report['warnings'][] = $message;
    }
}
