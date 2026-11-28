<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel salinan (mirror) dari database ERP. ID mengikuti ID di ERP,
 * diisi oleh perintah `erp:sync`. Tidak ditulis dari aplikasi absensi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_companies', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('code', 10)->unique();
            $table->string('nama');
            $table->text('address')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamp('synced_at')->nullable();
        });

        Schema::create('erp_divisions', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->timestamp('synced_at')->nullable();
        });

        Schema::create('erp_employees', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('employee_code')->unique();
            $table->string('name');
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('division_id')->nullable()->index();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            // Active | Resigned | Terminated
            $table->string('status', 20)->default('Active');
            $table->date('join_date')->nullable();
            $table->timestamp('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_employees');
        Schema::dropIfExists('erp_divisions');
        Schema::dropIfExists('erp_companies');
    }
};
