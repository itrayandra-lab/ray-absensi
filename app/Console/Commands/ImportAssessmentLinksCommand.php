<?php

namespace App\Console\Commands;

use App\Services\AssessmentImportService;
use Illuminate\Console\Command;

/**
 * Bulk impor link profil individu ke tabel assessments.
 *
 * Di production: upload file ke storage/app/imports/, lalu
 *   php artisan assessments:import-links                  (simulasi/dry-run)
 *   php artisan assessments:import-links --commit         (tulis ke database)
 * Kandidat yang terlewat (karyawan tidak ditemukan, link kosong/tidak valid) dicetak sebagai warning.
 */
class ImportAssessmentLinksCommand extends Command
{
    protected $signature = 'assessments:import-links {path? : Lokasi file Excel. Kosong = storage/app/imports/link-profil-individu-107-peserta.xlsx} {--commit : Tulis ke database. Tanpa opsi ini hanya simulasi} {--title=Profil Individu : Judul assessment untuk semua baris} {--notes= : Keterangan yang berlaku sama untuk semua baris}';

    protected $description = 'Bulk impor link assessment dari Excel (ID Karyawan + Link PDF)';

    public function handle(AssessmentImportService $service): int
    {
        $path = $this->argument('path') ?: storage_path('app/imports/link-profil-individu-107-peserta.xlsx');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $commit = (bool) $this->option('commit');
        $report = $service->run($path, $commit, null, (string) $this->option('title'), $this->option('notes'));

        $this->info($commit ? 'Data ditulis ke database.' : 'SIMULASI: tidak ada yang ditulis. Jalankan lagi dengan --commit untuk menulis.');
        $this->table(['Hasil', 'Jumlah'], [
            ['Diimpor (baru)', $report['imported']],
            ['Diperbarui (sudah ada)', $report['updated']],
            ['Terlewat', $report['skipped']],
        ]);

        foreach ($report['warnings'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
