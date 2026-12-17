<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission akun.setting (Setting Akun) dan kontak.view (Direktori Kontak).
 * Semua role diberi izin di awal karena keduanya dipakai semua karyawan; role lain bisa diatur di Role & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $permissions = Permission::whereIn('name', ['akun.setting', 'kontak.view'])->get();

        Role::whereIn('name', ['employee', 'hr', 'branch_admin', 'super_admin'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
