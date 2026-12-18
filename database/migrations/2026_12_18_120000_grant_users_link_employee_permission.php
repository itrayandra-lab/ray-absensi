<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * users.link_employee: hubungkan atau putuskan akun pengguna dengan data karyawan.
 * Diberikan ke Super Admin dan HR di awal; role lain bisa diatur di Role & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permission = Permission::findByName('users.link_employee', 'web');
        Role::whereIn('name', ['super_admin', 'hr'])->get()->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
