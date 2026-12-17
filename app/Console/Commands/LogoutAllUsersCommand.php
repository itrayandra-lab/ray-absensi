<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Keluarkan semua user yang sedang login. Semua user harus login ulang. */
class LogoutAllUsersCommand extends Command
{
    protected $signature = 'users:logout-all {--force : Lewati konfirmasi}';

    protected $description = 'Keluarkan semua user yang sedang login dan hapus cookie "ingat saya"';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Semua user yang sedang login akan keluar. Lanjutkan?')) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        // Session disimpan di database (SESSION_DRIVER=database), jadi cukup kosongkan tabelnya
        $sessions = DB::table(config('session.table', 'sessions'))->delete();

        // Ganti remember_token supaya cookie "ingat saya" yang sudah ada tidak berlaku lagi
        $users = User::query()->update(['remember_token' => null]);

        $this->info("Sesi dihapus: {$sessions}. User yang dikeluarkan dari cookie ingat saya: {$users}.");

        return self::SUCCESS;
    }
}
