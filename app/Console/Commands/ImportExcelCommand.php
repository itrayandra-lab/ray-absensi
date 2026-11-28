<?php

namespace App\Console\Commands;

use App\Services\ExcelImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportExcelCommand extends Command
{
    protected $signature = 'import:excel {path? : Lokasi file Excel} {--commit : Simpan ke database (tanpa opsi ini hanya simulasi)}';

    protected $description = 'Impor karyawan, divisi, dan jam kerja dari file Excel';

    public function handle(ExcelImportService $service): int
    {
        $path = $this->argument('path') ?? storage_path('app/imports/import-data-user-absensi.xlsx');

        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        try {
            $report = $service->run($path, (bool) $this->option('commit'));
        } catch (Throwable $e) {
            $this->error('Impor gagal, tidak ada data yang tersimpan: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Item', 'Jumlah'], [
            ['Jam kerja dibuat', $report['schedules_created']],
            ['Jam kerja diperbarui', $report['schedules_updated']],
            ['Divisi dibuat', $report['divisions_created']],
            ['Jabatan dibuat', $report['positions_created']],
            ['Karyawan dibuat', $report['employees_created']],
            ['Karyawan diperbarui', $report['employees_updated']],
            ['Jabatan diisi (default Employee)', $report['employees_position_set']],
        ]);

        if ($report['warnings']) {
            $this->warn('Catatan ('.count($report['warnings']).'):');
            foreach ($report['warnings'] as $w) {
                $this->line(' - '.$w);
            }
        }

        $this->line($report['committed']
            ? 'Data sudah disimpan ke database.'
            : 'Mode simulasi: tidak ada perubahan yang disimpan. Jalankan lagi dengan --commit untuk menyimpan.');

        return self::SUCCESS;
    }
}
