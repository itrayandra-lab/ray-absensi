<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - holdings: induk dari beberapa perusahaan
 * - companies.holding_id
 * - employee_branch_access: lokasi absen tambahan (lintas perusahaan) per karyawan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holdings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('holding_id')->nullable()->after('id');
            $table->foreign('holding_id')->references('id')->on('holdings')->nullOnDelete();
        });

        Schema::create('employee_branch_access', function (Blueprint $table) {
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->primary(['employee_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_branch_access');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['holding_id']);
            $table->dropColumn('holding_id');
        });

        Schema::dropIfExists('holdings');
    }
};
