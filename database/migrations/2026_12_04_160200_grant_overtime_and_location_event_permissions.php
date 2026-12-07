<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission overtime.review dan attendance.location_events.
 * Role yang sudah bisa menyetujui pengajuan (submissions.review) ikut diberi overtime.review,
 * dan role yang sudah bisa mengelola cabang (branches.manage) ikut diberi attendance.location_events.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $overtime = Permission::findOrCreate('overtime.review', 'web');
        $events = Permission::findOrCreate('attendance.location_events', 'web');

        Role::all()->each(function (Role $role) use ($overtime, $events) {
            if ($role->hasPermissionTo('submissions.review') && ! $role->hasPermissionTo($overtime)) {
                $role->givePermissionTo($overtime);
            }
            if ($role->hasPermissionTo('branches.manage') && ! $role->hasPermissionTo($events)) {
                $role->givePermissionTo($events);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
