<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_status_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->onDelete('cascade');
            $table->string('old_status', 20)->comment('Status sebelum perubahan');
            $table->string('new_status', 20)->comment('Status sesudah perubahan');
            $table->string('changed_by', 100)->comment('Command/User yang mengubah');
            $table->text('reason')->nullable()->comment('Alasan perubahan');
            $table->json('metadata')->nullable()->comment('Data tambahan: toleransi, check_in_at, batas, dll');
            $table->timestamp('changed_at');
            $table->index(['attendance_id', 'changed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_status_audits');
    }
};
