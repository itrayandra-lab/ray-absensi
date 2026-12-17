<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Menambah permission reports.detail. Role yang sudah bisa melihat rekap ikut diberi izin ini. */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permission = Permission::findOrCreate('reports.detail', 'web');

        Role::all()->each(function (Role $role) use ($permission) {
            if ($role->hasPermissionTo('reports.view') && ! $role->hasPermissionTo($permission)) {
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