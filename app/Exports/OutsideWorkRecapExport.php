<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Export Rekap Diluar Jam Kerja per karyawan, susunan kolom sama dengan halaman rekapnya. */
class OutsideWorkRecapExport implements FromArray, WithHeadings, WithTitle
{
    /** @param  list<array<string, mixed>>  $rows  hasil RecapService::outsideWorkRecap */
    public function __construct(private array $rows)
    {
    }

    public function headings(): array
    {
        return ['ID Karyawan', 'Nama', 'Perusahaan', 'Cabang', 'Divisi', 'Jabatan', 'Jam Kerja', 'Dinas (hari)', 'Perjalanan Dinas', 'Cuti (hari)', 'Izin (hari)', 'Sakit (hari)', 'Total Izin & Cuti (hari)', 'Lembur (kali)', 'Lembur (jam)'];
    }

    public function array(): array
    {
        return array_map(fn ($r) => [
            $r['employee_code'], $r['name'], $r['company'], $r['branch'], $r['division'], $r['position'], $r['schedule'],
            $r['dinas_days'], $r['dinas_trips'], $r['cuti_days'] ?? 0, $r['izin_days'] ?? 0, $r['sakit_days'] ?? 0, $r['leave_days'],
            $r['overtime_count'], $r['overtime_hours'],
        ], $this->rows);
    }

    public function title(): string
    {
        return 'Rekap Diluar Jam Kerja';
    }
}
