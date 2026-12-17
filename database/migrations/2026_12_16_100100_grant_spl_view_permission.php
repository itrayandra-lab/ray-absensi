<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Menambah permission spl.view. Role yang bisa meninjau lembur ikut diberi izin ini. */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permission = Permission::findOrCreate('spl.view', 'web');

        Role::all()->each(function (Role $role) use ($permission) {
            if ($role->hasPermissionTo('overtime.review') && ! $role->hasPermissionTo($permission)) {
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