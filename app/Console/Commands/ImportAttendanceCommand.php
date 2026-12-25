<?php

namespace App\Console\Commands;

use App\Services\AttendanceImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportAttendanceCommand extends Command
{
    protected $signature = 'import:attendance {path : Lokasi file export attendance Mekari (.xlsx)} {--dry-run : Hanya cek dan tampilkan hasil, tidak menyimpan apa pun} {--map=* : Petakan Employee ID Excel ke kode karyawan Humora, format ID_EXCEL=KODE_HUMORA (boleh diulang)}';

    protected $description = 'Impor absensi dari export Mekari. Jalankan dengan --dry-run dulu untuk memeriksa hasilnya';

    public function handle(AttendanceImportService $service): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $map = [];
        foreach ($this->option('map') as $pair) {
            if (! preg_match('/^([^=\s]+)=([^=\s]+)$/', $pair, $m)) {
                $this->error("Format --map salah: '{$pair}'. Gunakan --map=ID_EXCEL=KODE_HUMORA");

                return self::FAILURE;
            }
            $map[$m[1]] = $m[2];
            $this->line("Pemetaan ID: Excel {$m[1]} -> Humora {$m[2]}");
        }

        try {
            $r = $service->run($path, (bool) $this->option('dry-run'), $map);
        } catch (Throwable $e) {
            $this->error('Impor gagal, tidak ada data yang tersimpan: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info($r['dry_run'] ? 'DRY RUN: tidak ada data yang disimpan.' : 'Data absensi sudah disimpan.');
        $this->table(['Item', 'Jumlah'], [
            ['Total baris di file', $r['total']],
            [$r['dry_run'] ? 'Siap diimpor (akan dibuat)' : 'Berhasil diimpor', $r['dry_run'] ? $r['to_import'] : $r['imported']],
            [$r['dry_run'] ? 'Akan diperbarui dari Excel (sudah ada, jam berbeda)' : 'Diperbarui dari Excel', $r['dry_run'] ? $r['to_update'] : $r['updated']],
            ['Dilewati: sudah ada dan sama dengan Excel', $r['unchanged']],
            ['Dilewati: tanpa jam masuk', array_sum($r['skipped_no_checkin'])],
            ['Gagal', count($r['failed'])],
        ]);
        if ($r['from']) {
            $this->line("Rentang tanggal yang diimpor: {$r['from']} sampai {$r['to']}");
        }

        if ($r['skipped_no_checkin']) {
            $this->line('Rincian baris tanpa jam masuk:');
            foreach ($r['skipped_no_checkin'] as $reason => $n) {
                $this->line(" - {$reason}: {$n}");
            }
        }

        if ($r['changes']) {
            $this->line('Perbedaan Humora dan Excel (Excel dipakai), maksimal 25 contoh dari '.count($r['changes']).':');
            $this->table(['Karyawan', 'Tanggal', 'Humora (masuk - pulang)', 'Excel (dipakai)'], array_slice($r['changes'], 0, 25));
        }

        if ($r['failed']) {
            $this->warn('Baris gagal (perlu diperbaiki, tidak diimpor):');
            $this->table(['Baris Excel', 'Karyawan', 'Tanggal', 'Alasan'], $r['failed']);
        }

        if ($r['dry_run']) {
            $this->line('Jika hasil sudah sesuai, jalankan tanpa --dry-run untuk menyimpan.');
        }

        return self::SUCCESS;
    }
}
