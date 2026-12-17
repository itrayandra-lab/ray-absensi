<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Izin data sensitif karyawan (NIK, NPWP, rekening, BPJS) dan akhir kontrak.
 * Data sensitif: Super Admin dan HR. Akhir kontrak: hanya Super Admin. Role lain diatur di Role & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        $sensitive = Permission::findOrCreate('employees.sensitive', 'web');
        $contract = Permission::findOrCreate('employees.contract', 'web');

        Role::whereIn('name', ['super_admin', 'hr'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo($sensitive));

        Role::where('name', 'super_admin')->first()?->givePermissionTo($contract);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
