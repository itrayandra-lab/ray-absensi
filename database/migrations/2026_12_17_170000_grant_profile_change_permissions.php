<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * profil.edit: karyawan boleh mengajukan perubahan data pribadi/karyawan (semua role).
 * profil.approve: HR dan Super Admin menyetujui atau menolak pengajuan tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        Role::whereIn('name', ['employee', 'hr', 'branch_admin', 'super_admin'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo(Permission::findByName('profil.edit', 'web')));

        Role::whereIn('name', ['hr', 'super_admin'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo(Permission::findByName('profil.approve', 'web')));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
