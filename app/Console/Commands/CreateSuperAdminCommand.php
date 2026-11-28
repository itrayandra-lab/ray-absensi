<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat akun super admin lewat prompt interaktif.
 * Password tidak ditulis di perintah atau riwayat terminal.
 */
class CreateSuperAdminCommand extends Command
{
    protected $signature = 'user:create-super-admin';

    protected $description = 'Buat akun super admin (email dan password diminta secara interaktif)';

    public function handle(): int
    {
        $name = $this->ask('Nama', 'Super Admin');
        $email = $this->ask('Email login');
        $password = $this->secret('Password (min. 8 karakter, tidak tampil saat diketik)');
        $confirm = $this->secret('Ulangi password');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password, // di-hash otomatis oleh cast 'hashed' pada model User
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->info("Super admin {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
