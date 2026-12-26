<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/** Membuat permission Kompensa (payslip/loan/deduction.view). Tidak diberikan ke role mana pun: diatur dari Role & Hak Akses. */
return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::sync();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void {}
};
