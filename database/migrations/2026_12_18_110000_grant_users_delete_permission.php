<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * users.delete: hapus akun pengguna permanen. Hanya Super Admin di awal; role lain bisa diatur di Role & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        Role::where('name', 'super_admin')->first()
            ?->givePermissionTo(Permission::findByName('users.delete', 'web'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
