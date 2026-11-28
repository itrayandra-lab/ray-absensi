<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tabel companies dan divisions dibuat ulang dari tabel salinan ERP yang id-nya tidak auto increment.
 * Tanpa ini, menambah perusahaan atau divisi baru gagal dengan error "Field 'id' doesn't have a default value".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Kolom ini dirujuk foreign key, jadi pengecekan dimatikan sementara selama perubahan
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::statement('ALTER TABLE companies MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            DB::statement('ALTER TABLE divisions MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: auto increment hanya menambah kemampuan, tidak mengubah data.
    }
};
