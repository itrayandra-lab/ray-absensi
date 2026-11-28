<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Console\Command;

/**
 * Mengisi cabang absen utama untuk karyawan yang belum punya cabang.
 * Jika perusahaan karyawan hanya terhubung ke satu cabang, cabang itu dipakai.
 * Jika lebih dari satu, karyawan dicatat untuk diatur HR lewat menu Karyawan.
 */
class AssignHomeBranchCommand extends Command
{
    protected $signature = 'employee:assign-home-branch {--commit : Simpan ke database (tanpa opsi ini hanya simulasi)}';

    protected $description = 'Isi cabang absen utama karyawan dari cabang yang menerima perusahaannya';

    public function handle(): int
    {
        $employees = Employee::with('company')->whereNull('branch_id')->orderBy('name')->get();

        if ($employees->isEmpty()) {
            $this->info('Semua karyawan sudah punya cabang absen utama.');

            return self::SUCCESS;
        }

        $assigned = 0;
        $ambiguous = [];
        $noBranch = [];

        foreach ($employees as $employee) {
            $branches = Branch::whereHas('companies', fn ($q) => $q->where('companies.id', $employee->company_id))->get();

            if ($branches->count() === 1) {
                if ($this->option('commit')) {
                    $employee->update(['branch_id' => $branches->first()->id]);
                }
                $assigned++;
            } elseif ($branches->count() > 1) {
                $ambiguous[] = "{$employee->employee_code} {$employee->name} ({$employee->company_name}): ".$branches->pluck('name')->implode(', ');
            } else {
                $noBranch[] = "{$employee->employee_code} {$employee->name} ({$employee->company_name})";
            }
        }

        $this->table(['Item', 'Jumlah'], [
            ['Cabang diisi otomatis', $assigned],
            ['Perlu dipilih HR (lebih dari satu cabang)', count($ambiguous)],
            ['Belum ada cabang untuk perusahaannya', count($noBranch)],
        ]);

        if ($ambiguous) {
            $this->warn('Perlu dipilih HR lewat menu Karyawan:');
            foreach ($ambiguous as $line) {
                $this->line(' - '.$line);
            }
        }
        if ($noBranch) {
            $this->warn('Belum ada cabang yang menerima perusahaannya. Buat cabang di menu Cabang & Radius lalu jalankan ulang:');
            foreach (array_slice($noBranch, 0, 30) as $line) {
                $this->line(' - '.$line);
            }
            if (count($noBranch) > 30) {
                $this->line(' ... dan '.(count($noBranch) - 30).' lainnya');
            }
        }

        $this->line($this->option('commit')
            ? 'Cabang sudah disimpan ke database.'
            : 'Mode simulasi: tidak ada perubahan yang disimpan. Jalankan dengan --commit untuk menyimpan.');

        return self::SUCCESS;
    }
}
