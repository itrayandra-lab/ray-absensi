<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nilai assessment per karyawan. Satu karyawan boleh punya banyak assessment,
 * dan setiap assessment membawa satu link (bukti/detail). Isi manual oleh admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('title', 255);
            $table->decimal('score', 6, 2)->nullable();
            $table->string('link', 2048)->nullable();
            $table->date('assessed_at')->nullable();
            $table->string('notes', 2000)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'assessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
