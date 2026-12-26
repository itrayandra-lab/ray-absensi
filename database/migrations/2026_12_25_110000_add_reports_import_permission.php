<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Membuat reports.import dan memberikannya ke super_admin saja. Role lain diatur dari Role & Hak Akses. */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();
        Role::where('name', 'super_admin')->first()?->givePermissionTo('reports.import');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void {}
};
