<?php

use App\Models\User;
use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Membuat permission dan role bawaan, lalu memberi role ke user yang sudah ada
 * berdasarkan kolom `users.role` lama. Kolom itu tetap diisi sebagai cerminan,
 * tetapi pengecekan akses sekarang memakai permission.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        DB::table('users')->orderBy('id')->each(function ($row) {
            $user = User::find($row->id);
            if ($user && $user->role && ! $user->hasRole($user->role)) {
                $user->assignRole($user->role);
            }
        });
    }

    public function down(): void
    {
        // Data role tidak dihapus saat rollback agar tidak kehilangan pengaturan akses.
    }
};
