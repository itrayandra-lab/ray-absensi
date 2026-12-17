<?php

namespace App\Exports;

use App\Models\Employee;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class EmployeeExport implements FromCollection, WithHeadings, WithTitle
{
    /** @param  Collection<int, Employee>  $employees */
    public function __construct(private Collection $employees)
    {
    }

    public function headings(): array
    {
        return ['ID karyawan', 'Nama', 'Email', 'No. HP', 'Status', 'Perusahaan', 'Divisi', 'Jabatan', 'Cabang utama', 'Cabang tambahan', 'Jam kerja', 'Tanggal bergabung', 'Bebas lokasi'];
    }

    public function collection(): Collection
    {
        return $this->employees->map(fn (Employee $e) => [
            $e->employee_code,
            $e->name,
            $e->email ?: $e->user?->email,
            $e->phone,
            __('humora.status.employee.'.$e->status),
            $e->company_name,
            $e->division_name,
            $e->position?->name,
            $e->branch?->name,
            $e->permittedBranches->pluck('name')->implode(', '),
            $e->workSchedule?->name,
            $e->join_date?->format('Y-m-d'),
            $e->bebas_lokasi ? 'Ya' : 'Tidak',
        ]);
    }

    public function title(): string
    {
        return 'Data Karyawan';
    }
}