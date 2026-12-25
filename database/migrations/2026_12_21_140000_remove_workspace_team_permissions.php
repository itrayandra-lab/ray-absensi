<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Tim dihapus dari sisi karyawan: memantau karyawan lain hanya lewat menu admin (workspace.monitor.*). */
return new class extends Migration
{
    public function up(): void
    {
        Permission::whereIn('name', ['workspace.team.view', 'workspace.team.detail'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin lama tidak dibuat ulang.
    }
};
