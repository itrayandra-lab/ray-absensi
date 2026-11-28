<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Membaca nama perusahaan dari file Excel, lalu meminta data untuk setiap perusahaan yang belum ada.
 * Setelah itu jalankan lagi `import:excel --commit` agar karyawan terhubung ke perusahaannya.
 */
class InputMissingCompaniesCommand extends Command
{
    protected $signature = 'company:input-missing {path? : Lokasi file Excel}';

    protected $description = 'Input perusahaan dari Excel yang belum ada di database';

    public function handle(): int
    {
        $path = $this->argument('path') ?? storage_path('app/imports/import-data-user-absensi.xlsx');

        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        try {
            $names = $this->companyNamesFromExcel($path);
        } catch (Throwable $e) {
            $this->error('Gagal membaca Excel: '.$e->getMessage());

            return self::FAILURE;
        }

        $missing = $names->filter(fn ($name) => ! Company::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($name)])->exists())->values();

        if ($missing->isEmpty()) {
            $this->info('Semua perusahaan di Excel sudah ada di database.');

            return self::SUCCESS;
        }

        $this->info('Perusahaan yang belum ada: '.$missing->count());
        $this->line('Isi data untuk setiap perusahaan. Kode wajib diisi dan harus unik. Alamat, email, dan telepon boleh dikosongkan.');
        $this->newLine();

        foreach ($missing as $name) {
            $this->line("<fg=cyan>{$name}</>");

            $code = $this->askUniqueCode($this->suggestCode($name));
            $address = $this->ask('  Alamat (kosongkan jika tidak ada)', null);
            $email = $this->askOptionalEmail();
            $phone = $this->ask('  Telepon (kosongkan jika tidak ada)', null);

            Company::create([
                'code' => $code,
                'nama' => $name,
                'address' => $address ?: null,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
            ]);

            $this->info("  Tersimpan: {$name} ({$code})");
            $this->newLine();
        }

        $this->info('Selesai. Jalankan "php artisan import:excel --commit" agar karyawan terhubung ke perusahaannya.');

        return self::SUCCESS;
    }

    /** @return \Illuminate\Support\Collection<int, string> nama perusahaan unik dari sheet employee */
    private function companyNamesFromExcel(string $path)
    {
        $sheet = IOFactory::load($path)->getSheetByName('employee');
        if (! $sheet) {
            throw new \RuntimeException("Sheet 'employee' tidak ditemukan.");
        }

        $rows = $sheet->toArray(null, true, true, false);
        array_shift($rows); // header

        return collect($rows)
            ->map(fn ($row) => trim((string) ($row[4] ?? '')))
            ->filter(fn ($name) => $name !== '')
            ->unique(fn ($name) => mb_strtolower($name))
            ->values();
    }

    private function suggestCode(string $name): string
    {
        $words = preg_split('/\s+/', preg_replace('/[^A-Za-z\s]/', '', $name)) ?: [];
        $words = array_values(array_filter($words, fn ($w) => $w !== '' && ! in_array(strtoupper($w), ['PT', 'CV'], true)));

        $code = count($words) > 1
            ? implode('', array_map(fn ($w) => strtoupper(substr($w, 0, 1)), $words))
            : strtoupper(substr($words[0] ?? 'CMP', 0, 4));

        return substr($code, 0, 10);
    }

    private function askUniqueCode(string $suggest): string
    {
        while (true) {
            $code = Str::upper(trim((string) $this->ask('  Kode perusahaan', $suggest)));

            if ($code === '') {
                $this->error('  Kode tidak boleh kosong.');
                continue;
            }
            if (mb_strlen($code) > 10) {
                $this->error('  Kode maksimal 10 karakter.');
                continue;
            }
            if (Company::where('code', $code)->exists()) {
                $this->error("  Kode {$code} sudah dipakai, pilih kode lain.");
                continue;
            }

            return $code;
        }
    }

    private function askOptionalEmail(): ?string
    {
        while (true) {
            $email = trim((string) $this->ask('  Email (kosongkan jika tidak ada)', ''));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email ?: null;
            }
            $this->error('  Format email tidak valid.');
        }
    }
}
