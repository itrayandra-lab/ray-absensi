<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission employees.export. Role yang sudah bisa mengelola karyawan ikut diberi izin ini;
 * role lain tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permission = Permission::findOrCreate('employees.export', 'web');

        Role::all()->each(function (Role $role) use ($permission) {
            if ($role->hasPermissionTo('employees.manage') && ! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};