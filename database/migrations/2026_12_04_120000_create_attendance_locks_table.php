<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kunci absensi per cut-off payroll. Setiap kunci berlaku untuk semua tanggal sampai `locked_through`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_locks', function (Blueprint $table) {
            $table->id();
            $table->date('locked_through');
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_locks');
    }
};
