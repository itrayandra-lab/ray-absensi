<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu cabang/titik lokasi bisa menerima beberapa perusahaan.
 * Karyawan dari perusahaan yang terhubung boleh absen di cabang tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_company', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->primary(['branch_id', 'company_id']);
        });

        // Pindahkan relasi lama (satu perusahaan per cabang) ke tabel penghubung
        foreach (DB::table('branches')->whereNotNull('company_id')->get(['id', 'company_id']) as $row) {
            DB::table('branch_company')->insert(['branch_id' => $row->id, 'company_id' => $row->company_id]);
        }

        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('id');
            $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete();
        });

        // Ambil perusahaan pertama yang terhubung sebagai relasi tunggal
        foreach (DB::table('branch_company')->get() as $row) {
            DB::table('branches')->where('id', $row->branch_id)->whereNull('company_id')
                ->update(['company_id' => $row->company_id]);
        }

        Schema::dropIfExists('branch_company');
    }
};
