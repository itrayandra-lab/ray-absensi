<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission attendance.logs.export. Role yang sudah bisa melihat log (attendance.logs.view)
 * ikut diberi izin ini supaya tombol export langsung tersedia untuk mereka.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $export = Permission::findOrCreate('attendance.logs.export', 'web');

        Role::all()->each(function (Role $role) use ($export) {
            if ($role->hasPermissionTo('attendance.logs.view') && ! $role->hasPermissionTo($export)) {
                $role->givePermissionTo($export);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
