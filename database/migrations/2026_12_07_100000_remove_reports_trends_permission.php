<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Fitur Tren Kepatuhan dihapus, jadi permission reports.trends ikut dihapus dari role mana pun. */
return new class extends Migration
{
    public function up(): void
    {
        Permission::where('name', 'reports.trends')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Tidak dikembalikan: fiturnya sudah dihapus.
    }
};
