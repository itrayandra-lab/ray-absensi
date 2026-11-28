<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghubungkan data absensi ke data ERP:
 * - employees: nama dan NIK diambil dari ERP (erp_employees), bukan diisi ulang.
 * - departments lokal dihapus, divisi diambil dari ERP.
 * - branches: dikaitkan ke perusahaan ERP.
 * Tabel employees dan departments masih kosong saat migrasi ini dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropUnique(['employee_code']);
            $table->dropColumn(['employee_code', 'name']);
            $table->unsignedBigInteger('erp_employee_id')->unique()->after('id');
            $table->foreign('erp_employee_id')->references('id')->on('erp_employees')->restrictOnDelete();
        });

        Schema::dropIfExists('departments');

        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('id');
            $table->foreign('company_id')->references('id')->on('erp_companies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['erp_employee_id']);
            $table->dropUnique(['erp_employee_id']);
            $table->dropColumn('erp_employee_id');
            $table->string('employee_code')->unique();
            $table->string('name');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }
};
