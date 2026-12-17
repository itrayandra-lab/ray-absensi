<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menggabungkan akun ganda dengan nama yang sama. Akun SSO (punya email dan sso_sub, tanpa username)
 * menyerahkan email dan sso_sub ke akun karyawan (punya username), lalu emailnya diberi awalan "old.".
 * Tidak ada baris yang dihapus.
 */
class MergeDuplicateUsersCommand extends Command
{
    protected $signature = 'users:merge-duplicates {--commit : Tulis ke database. Tanpa opsi ini hanya simulasi} {--dry-run : Simulasi saja. Tidak bisa dipakai bersama --commit}';

    protected $description = 'Gabungkan akun user ganda (nama sama): email dan sso_sub pindah ke akun karyawan, email akun lama diberi awalan old.';

    public function handle(): int
    {
        if ($this->option('dry-run') && $this->option('commit')) {
            $this->error('Pakai salah satu: --dry-run (simulasi) atau --commit (tulis), jangan keduanya.');

            return self::FAILURE;
        }

        $commit = (bool) $this->option('commit');
        $groups = User::orderBy('id')->get()
            ->groupBy(fn (User $u) => mb_strtolower(trim(preg_replace('/\s+/', ' ', $u->name))))
            ->filter(fn ($g) => $g->count() > 1);

        // Hanya pasangan yang jelas: akun karyawan tanpa email dan akun SSO tanpa username. Sisanya dilewati.
        $moves = [];
        $skipped = [];
        $done = 0;
        foreach ($groups as $group) {
            [$base, $dup] = [$group->first(), $group->last()];
            if ($group->count() === 2 && $base->email && str_starts_with((string) $dup->email, 'old.')) {
                $done++;

                continue;
            }
            $clear = $group->count() === 2 && $base->username && ! $base->email && ! $base->sso_sub
                && $dup->email && ! $dup->username && ! str_starts_with($dup->email, 'old.');
            $clear
                ? $moves[] = ['base' => $base, 'dup' => $dup, 'email' => $dup->email, 'sso_sub' => $dup->sso_sub]
                : $skipped[] = $base->name;
        }

        DB::beginTransaction();
        try {
            foreach ($moves as $m) {
                // Kosongkan dulu di akun lama karena email dan sso_sub bersifat unik
                $m['dup']->forceFill(['email' => 'old.'.$m['email'], 'sso_sub' => null])->save();
                $m['base']->forceFill(['email' => $m['email'], 'sso_sub' => $m['sso_sub']])->save();
            }
            $commit ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($commit && $moves) {
            $path = storage_path('app/backups/users-merge-'.now()->format('Ymd-His').'.json');
            @mkdir(dirname($path), 0775, true);
            file_put_contents($path, json_encode(array_map(
                fn ($m) => ['base_id' => $m['base']->id, 'dup_id' => $m['dup']->id, 'email' => $m['email'], 'sso_sub' => $m['sso_sub']], $moves
            ), JSON_PRETTY_PRINT));
            $this->line("Cadangan nilai lama: $path");
        }

        $this->info($commit ? 'Data ditulis ke database.' : 'SIMULASI: tidak ada yang ditulis. Jalankan lagi dengan --commit.');
        $this->table(['Akun karyawan', 'Username', 'Akun lama', 'Email dipindah'], array_map(
            fn ($m) => [$m['base']->id, $m['base']->username, $m['dup']->id, $m['email']], $moves
        ));
        $this->line("Pasangan siap digabung: ".count($moves).". Sudah digabung sebelumnya: $done.");
        foreach ($skipped as $name) {
            $this->warn("Dilewati (tidak jelas): $name");
        }

        return self::SUCCESS;
    }
}
