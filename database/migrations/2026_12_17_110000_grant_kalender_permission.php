<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission kalender.view untuk menu Kalender di Home. Role karyawan dan Super Admin diberi izin di awal,
 * role lain diatur lewat Role & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permission = Permission::findOrCreate('kalender.view', 'web');

        Role::whereIn('name', ['employee', 'super_admin'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
