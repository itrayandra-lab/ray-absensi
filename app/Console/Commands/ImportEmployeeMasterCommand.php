<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Melengkapi data karyawan dari Excel HR. Data yang sudah ada di Humora adalah sumber utama:
 * nilai yang sudah terisi tidak pernah ditimpa, dan karyawan yang belum ada hanya ditambahkan.
 */
class ImportEmployeeMasterCommand extends Command
{
    private string $conn;

    protected $signature = 'employees:import-hr {path? : Lokasi file Excel data karyawan. Kosong = storage/app/imports/employee data.xlsx} {--commit : Tulis ke database. Tanpa opsi ini hanya simulasi} {--dry-run : Simulasi saja, tidak menulis apa pun. Tidak bisa dipakai bersama --commit} {--connection= : Koneksi database tujuan, misalnya server. Kosong = database di .env} {--exclude=* : Kode karyawan yang dilewati, misalnya karyawan yang sudah dihapus}';

    protected $description = 'Melengkapi data karyawan dari Excel HR tanpa menimpa data Humora yang sudah ada';

    /** Nama "Branch Name" di Excel (sebenarnya perusahaan) => nama perusahaan di Humora. */
    private const COMPANY_MAP = [
        'PT. LUNARAY CAHYA ABADI' => 'PT LUNARAY CAHYA ABADI',
        'PT. LUNARAY CAHYA ABADI (Bandung)' => 'PT LUNARAY CAHYA ABADI',
        'CV. DIAN INDAH ABADI' => 'CV DIAN INDAH ABADI',
        'PT. LABCOS INOVASI INDONESIA' => 'LABCOS',
    ];

    /** Kolom Excel => kolom Humora yang diisi jika masih kosong. */
    private const FIELDS = [
        'Email' => 'email',
        'Join Date' => 'join_date',
        'Date Of Birth' => 'birth_date',
        'Gender' => 'gender',
        'Place Of Birth' => 'place_of_birth',
        'Religion' => 'religion',
        'Additional Phone Number' => 'additional_phone',
        'Citizen ID Address' => 'citizen_address',
        'Residential Address' => 'residential_address',
        'Postal Code' => 'postal_code',
        'NIK (NPWP 16 digit)' => 'nik',
        'NPWP' => 'npwp',
        'Bank Name' => 'bank_name',
        'Bank Account' => 'bank_account',
        'Bank Account Holder' => 'bank_account_holder',
        'BPJS Ketenagakerjaan' => 'bpjs_ketenagakerjaan',
        'BPJS Ketenagakerjaan Date' => 'bpjs_ketenagakerjaan_date',
        'BPJS Kesehatan' => 'bpjs_kesehatan',
        'BPJS Kesehatan Date' => 'bpjs_kesehatan_date',
        'Employment Status End Date' => 'contract_end_date',
    ];

    private const DATE_COLUMNS = ['join_date', 'birth_date', 'bpjs_ketenagakerjaan_date', 'bpjs_kesehatan_date', 'contract_end_date'];

    public function handle(): int
    {
        $rows = IOFactory::load($this->argument('path') ?: storage_path('app/imports/employee data.xlsx'))->getActiveSheet()->toArray(null, true, true, false);
        $header = array_flip(array_map(fn ($h) => trim((string) $h), array_shift($rows)));
        if ($this->option('dry-run') && $this->option('commit')) {
            $this->error('Pakai salah satu: --dry-run (simulasi) atau --commit (tulis), jangan keduanya.');

            return self::FAILURE;
        }
        $commit = (bool) $this->option('commit');
        $excluded = array_map('strval', (array) $this->option('exclude'));
        $this->conn = $this->option('connection') ?: config('database.default');
        if ($this->conn !== config('database.default') && blank(config("database.connections.{$this->conn}.host"))) {
            $this->error("Koneksi [{$this->conn}] belum diatur. Isi SERVER_DB_* di .env dulu.");

            return self::FAILURE;
        }
        if (! Schema::connection($this->conn)->hasColumn('employees', 'citizen_address')) {
            $this->error("Koneksi [{$this->conn}] belum punya kolom alamat. Jalankan migrate ke database itu dulu.");

            return self::FAILURE;
        }


        $stats = ['diperbarui' => 0, 'kolom_diisi' => 0, 'ditambahkan' => 0, 'beda_diabaikan' => 0, 'dilewati' => 0];
        $created = [];
        $notes = [];

        DB::connection($this->conn)->beginTransaction();
        try {
            foreach ($rows as $row) {
                $value = fn (string $column) => isset($header[$column]) ? (trim((string) ($row[$header[$column]] ?? '')) ?: null) : null;

                $code = $value('Employee ID');
                if (! $code) {
                    continue;
                }
                if (in_array($code, $excluded, true)) {
                    $stats['dilewati']++;

                    continue;
                }

                $employee = Employee::on($this->conn)->where('employee_code', $code)->first();

                if ($employee) {
                    $this->fillMissing($employee, $row, $header, $stats, $notes);
                    continue;
                }

                $company = $this->companyFor($value('Branch Name'));
                if (! $company) {
                    $stats['dilewati']++;
                    $notes[] = "$code {$value('Name')}: perusahaan '".$value('Branch Name')."' tidak ditemukan di Humora";

                    continue;
                }

                $attributes = [
                    'employee_code' => $code,
                    'name' => $value('Name'),
                    'company_id' => $company->id,
                    'status' => Employee::STATUS_ACTIVE,
                    'phone' => $this->normalizePhone($value('Phone Number')),
                ];
                foreach (self::FIELDS as $column => $field) {
                    $attributes[$field] = $this->cleanValue($field, $value($column));
                }

                Employee::on($this->conn)->create($attributes);
                $stats['ditambahkan']++;
                $created[] = "$code {$value('Name')}";
            }

            $commit ? DB::connection($this->conn)->commit() : DB::connection($this->conn)->rollBack();
        } catch (\Throwable $e) {
            DB::connection($this->conn)->rollBack();
            throw $e;
        }

        $this->info($commit ? 'Data ditulis ke database.' : 'SIMULASI: tidak ada yang ditulis. Jalankan lagi dengan --commit.');
        $this->table(['Hasil', 'Jumlah'], collect($stats)->map(fn ($n, $k) => [$k, $n])->values()->all());

        if ($created) {
            $this->line('Karyawan baru:');
            foreach ($created as $line) {
                $this->line("  - $line");
            }
        }
        foreach ($notes as $note) {
            $this->warn($note);
        }

        return self::SUCCESS;
    }

    /** Isi kolom yang masih kosong di Humora. Nilai yang berbeda hanya dihitung, tidak ditulis. */
    private function fillMissing(Employee $employee, array $row, array $header, array &$stats, array &$notes): void
    {
        $changes = [];
        $value = fn (string $column) => isset($header[$column]) ? (trim((string) ($row[$header[$column]] ?? '')) ?: null) : null;

        foreach (self::FIELDS as $column => $field) {
            $incoming = $this->cleanValue($field, $value($column));
            if ($incoming === null) {
                continue;
            }

            $current = $employee->getAttribute($field);
            if ($current instanceof \DateTimeInterface) {
                $current = $current->format('Y-m-d');
            }
            if ($current === null || $current === '') {
                $changes[$field] = $incoming;
            } elseif ((string) $this->comparable($field, $current) !== (string) $this->comparable($field, $incoming)) {
                $stats['beda_diabaikan']++;
            }
        }

        // Telepon: Humora tetap sumber utama, Excel hanya mengisi kalau kosong
        $phone = $this->normalizePhone($value('Phone Number'));
        if ($phone && blank($employee->phone)) {
            $changes['phone'] = $phone;
        } elseif ($phone && $this->normalizePhone($employee->phone) !== $phone) {
            $stats['beda_diabaikan']++;
        }

        if ($changes) {
            $employee->fill($changes)->save();
            $stats['diperbarui']++;
            $stats['kolom_diisi'] += count($changes);
        }
    }

    private function companyFor(?string $branchName): ?Company
    {
        if (! $branchName) {
            return null;
        }

        $name = self::COMPANY_MAP[$branchName] ?? null;

        return $name ? Company::on($this->conn)->where('nama', $name)->first() : null;
    }

    /** Nomor telepon disimpan dengan awalan 08. */
    private function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return str_starts_with($digits, '8') ? '0'.$digits : ($digits ?: null);
    }

    /** Tanggal hanya diterima dalam format YYYY-MM-DD. */
    private function cleanValue(string $field, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (in_array($field, self::DATE_COLUMNS, true)) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
        }

        if ($field === 'additional_phone') {
            return $this->normalizePhone($value);
        }

        return $field === 'email' ? mb_strtolower($value) : $value;
    }

    /** Pembanding untuk mendeteksi perbedaan: email tidak peka huruf besar, nomor tanpa spasi. */
    private function comparable(string $field, ?string $value): ?string
    {
        return match ($field) {
            'email' => mb_strtolower((string) $value),
            'nik', 'npwp', 'bank_account', 'bpjs_ketenagakerjaan', 'bpjs_kesehatan' => preg_replace('/\D/', '', (string) $value),
            default => (string) $value,
        };
    }
}
