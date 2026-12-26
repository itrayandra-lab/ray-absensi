<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Pantau Ruang Kerja (admin): hanya Super Admin dan HR di awal, role lain diatur di Role & Hak Akses. */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();
        Role::whereIn('name', ['super_admin', 'hr'])->get()->each(fn (Role $role) => $role->givePermissionTo(['workspace.monitor.view', 'workspace.monitor.detail']));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
