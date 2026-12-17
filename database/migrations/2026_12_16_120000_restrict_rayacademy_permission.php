<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menu RayAcademy sempat ikut diberikan ke semua role, sehingga muncul untuk semua user.
 * Cabut dari role karyawan dan sisakan Super Admin. Role lain diberi izin lewat Role & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::findOrCreate('rayacademy.view', 'web');

        Role::where('name', 'employee')->first()?->revokePermissionTo($permission);
        Role::where('name', 'super_admin')->first()?->givePermissionTo($permission);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
