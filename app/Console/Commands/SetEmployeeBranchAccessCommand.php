<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Atur cabang utama dan cabang tambahan karyawan per perusahaan.
 * Cabang tambahan selain yang ditulis di sini dicabut.
 *
 * php artisan employees:set-branches --dry-run   (cek dulu)
 * php artisan employees:set-branches             (terapkan)
 */
class SetEmployeeBranchAccessCommand extends Command
{
    protected $signature = 'employees:set-branches {--dry-run : Tampilkan perubahan tanpa menyimpan}';

    protected $description = 'Atur cabang utama dan cabang tambahan karyawan berdasarkan perusahaannya';

    /** Nama perusahaan (kolom nama) => cabang utama + cabang tambahan. Perusahaan lain tidak disentuh. */
    private const RULES = [
        'CV DIAN INDAH ABADI' => ['home' => 'CV DIan Indah Abadi', 'extra' => ['PT LUNARAY CAHYA ABADI']],
        'PT LUNARAY CAHYA ABADI' => ['home' => 'PT LUNARAY CAHYA ABADI', 'extra' => ['CV DIan Indah Abadi']],
        'PT RAYANDRA ATAULLAH ARYAGUNA' => ['home' => 'Kopilatory', 'extra' => ['PT LUNARAY CAHYA ABADI']],
        'APOTEK PARAHYANGAN SUITE' => ['home' => 'Apotek Parahyangan', 'extra' => ['PT LUNARAY CAHYA ABADI']],
        'MYKLON' => ['home' => 'PT LUNARAY CAHYA ABADI', 'extra' => ['Apotek Parahyangan']],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $branches = Branch::all()->keyBy(fn (Branch $b) => $this->key($b->name));

        $changed = 0;

        foreach (self::RULES as $companyName => $rule) {
            $company = Company::all()->first(fn (Company $c) => $this->key($c->nama) === $this->key($companyName));
            if (! $company) {
                $this->warn("Perusahaan \"{$companyName}\" tidak ditemukan, dilewati.");
                continue;
            }

            $home = $branches->get($this->key($rule['home']));
            $extras = collect($rule['extra'])->map(fn (string $name) => $branches->get($this->key($name)));

            if (! $home || $extras->contains(null)) {
                $this->error("Nama cabang untuk \"{$companyName}\" tidak cocok dengan data cabang. Tidak ada yang diubah untuk perusahaan ini.");
                return self::FAILURE;
            }

            $accessIds = $extras->push($home)->pluck('id')->unique()->values()->all();

            $employees = Employee::where('company_id', $company->id)->with('permittedBranches')->get();
            $this->line(sprintf('%s: %d karyawan → utama "%s", tambahan %s',
                $company->nama, $employees->count(), $home->name, $extras->pluck('name')->implode(', ')));

            foreach ($employees as $employee) {
                $current = $employee->permittedBranches->pluck('id')->sort()->values()->all();
                $wanted = collect($accessIds)->sort()->values()->all();

                if ($employee->branch_id === $home->id && $current === $wanted) {
                    continue;
                }

                $changed++;
                if ($dryRun) {
                    continue;
                }

                DB::transaction(function () use ($employee, $home, $accessIds) {
                    $employee->update(['branch_id' => $home->id]);
                    $employee->permittedBranches()->sync($accessIds);
                });
            }
        }

        $this->newLine();
        $this->info(($dryRun ? 'Dry run: ' : '')."{$changed} karyawan ".($dryRun ? 'akan diubah.' : 'diperbarui.'));

        return self::SUCCESS;
    }

    private function key(?string $name): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }
}
