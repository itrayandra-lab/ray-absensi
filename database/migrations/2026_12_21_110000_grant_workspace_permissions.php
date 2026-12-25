<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Permission Ruang Kerja per fitur dan aksi. Karyawan, HR, dan Super Admin mendapat semuanya di awal. */
return new class extends Migration
{
    public function up(): void
    {
        // Izin satu-per-submenu dari rancangan awal diganti izin per aksi
        Permission::whereIn('name', ['workspace.worklog', 'workspace.task', 'workspace.team', 'workspace.organization'])->delete();

        AccessCatalog::sync();

        $names = Permission::where('name', 'like', 'workspace.%')->where('name', 'not like', 'workspace.monitor.%')->pluck('name')->all();
        Role::whereIn('name', ['super_admin', 'hr', 'employee'])->get()->each(fn (Role $role) => $role->givePermissionTo($names));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
