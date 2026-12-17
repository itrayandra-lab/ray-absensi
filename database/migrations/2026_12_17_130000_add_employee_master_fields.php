<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data karyawan dari HR: jenis kelamin, NIK, NPWP, rekening, BPJS, dan akhir kontrak.
 * Kolom NIK, NPWP, rekening, dan nomor BPJS disimpan terenkripsi (cast "encrypted" di model), jadi berbentuk text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('gender', 20)->nullable();
            $table->text('nik')->nullable();
            $table->text('npwp')->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->text('bank_account')->nullable();
            $table->string('bank_account_holder', 150)->nullable();
            $table->text('bpjs_ketenagakerjaan')->nullable();
            $table->date('bpjs_ketenagakerjaan_date')->nullable();
            $table->text('bpjs_kesehatan')->nullable();
            $table->date('bpjs_kesehatan_date')->nullable();
            $table->date('contract_end_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'gender', 'nik', 'npwp', 'bank_name', 'bank_account', 'bank_account_holder',
                'bpjs_ketenagakerjaan', 'bpjs_ketenagakerjaan_date', 'bpjs_kesehatan', 'bpjs_kesehatan_date',
                'contract_end_date',
            ]);
        });
    }
};
