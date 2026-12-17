<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menambah permission rayacademy.view. Sengaja tidak diberikan ke role mana pun di sini:
 * izin diatur dari menu Pengguna & Akses / Role & Hak Akses (lihat migrasi restrict_rayacademy_permission).
 */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();

        Permission::findOrCreate('rayacademy.view', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin tidak dihapus saat rollback agar pengaturan akses tidak hilang.
    }
};
