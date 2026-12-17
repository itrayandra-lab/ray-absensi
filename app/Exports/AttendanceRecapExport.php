<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class AttendanceRecapExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(private array $rows)
    {
    }

    public function headings(): array
    {
        return ['ID karyawan', 'Nama', 'Perusahaan', 'Cabang', 'Divisi', 'Jabatan', 'Jam Kerja', 'Hari Kerja', 'Hadir', 'Tepat Waktu', 'Terlambat', 'Dinas', 'Izin & Cuti', 'Tidak Hadir', 'Lembur (jam)', 'Di Luar Radius', 'Lupa Work Off', 'Menunggu Persetujuan'];
    }

    public function array(): array
    {
        return array_map(fn ($r) => [
            $r['employee_code'], $r['name'], $r['company'], $r['branch'], $r['division'], $r['position'], $r['schedule'],
            $r['work_days'], $r['present'], $r['on_time'], $r['late'], $r['dinas'], $r['leave'], $r['alpha'],
            $r['overtime_hours'], $r['out_of_radius'], $r['missing_checkout'], $r['pending_review'],
        ], $this->rows);
    }

    public function title(): string
    {
        return 'Rekap Absensi';
    }
}
