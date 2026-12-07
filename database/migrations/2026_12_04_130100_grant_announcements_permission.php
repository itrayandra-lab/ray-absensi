<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission announcements.manage. Role yang bisa melihat semua cabang (HR dan super admin)
 * ikut diberi izin ini; role lain tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permission = Permission::findOrCreate('announcements.manage', 'web');

        Role::all()->each(function (Role $role) use ($permission) {
            if ($role->hasPermissionTo('data.all_branches') && ! $role->hasPermissionTo($permission)) {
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
