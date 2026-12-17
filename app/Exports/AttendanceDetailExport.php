<?php

namespace App\Exports;

use App\Models\Employee;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Detail absensi satu karyawan dengan susunan kolom template Talenta, satu baris per hari.
 * Jam lembur diambil dari pengajuan lembur yang disetujui. Shift code/label dan lembur sebelum/sesudah dikosongkan.
 */
class AttendanceDetailExport implements FromArray, WithHeadings, WithTitle
{
    /** @param  list<array<string, mixed>>  $days  hasil AttendanceDetailService::build, dari tanggal paling awal */
    public function __construct(private Employee $employee, private array $days)
    {
    }

    public function headings(): array
    {
        return [
            'Employee ID*', 'Full Name', 'Date*', 'Shift', 'Shift Code', 'Shift Label', 'Schedule In', 'Schedule Out',
            'Attendance Code', 'Check In', 'Check Out', 'Overtime Check In', 'Overtime Check Out', 'Overtime Before',
            'Overtime After', 'Overtime Break Before', 'Overtime Break After', 'Time Off Code', 'Time Off Halfday',
            'Time Off Schedule In', 'Time Off Schedule Out', 'Branch',
        ];
    }

    public function array(): array
    {
        $shift = $this->employee->workSchedule?->name;
        $branch = $this->employee->homeBranch()?->name;

        return array_map(function (array $day) use ($shift, $branch) {
            [$schedIn, $schedOut] = $day['hours'] ? explode('–', $day['hours']) : [null, null];

            // DLK = dinas luar kota (sesuai kode kehadiran di PRD), H = hadir
            $attendanceCode = match (true) {
                $day['label'] === 'Dinas' => 'DLK',
                (bool) $day['in'] => 'H',
                default => null,
            };

            return [
                $this->employee->employee_code,
                $this->employee->name,
                $day['date']->format('Y-m-d'),
                $shift,
                null,
                null,
                $schedIn,
                $schedOut,
                $attendanceCode,
                $day['in'],
                $day['out'],
                $day['ot_in'], $day['ot_out'], null, null, null, null,
                $day['leave_type'],
                null, null, null,
                $branch,
            ];
        }, $this->days);
    }

    public function title(): string
    {
        return Str::limit($this->employee->name, 31, '');
    }
}
