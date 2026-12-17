<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nomor Surat Perintah Lembur (SPL), terbit saat pengajuan lembur disetujui. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->string('spl_number', 32)->nullable()->unique()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropUnique(['spl_number']);
            $table->dropColumn('spl_number');
        });
    }
};