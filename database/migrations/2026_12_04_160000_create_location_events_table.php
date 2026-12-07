<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lokasi absen khusus (event): semua karyawan boleh absen di cabang ini pada rentang tanggal tertentu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_events');
    }
};
