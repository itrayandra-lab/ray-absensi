<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->date('work_date');

            $table->dateTime('check_in_at')->nullable();
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_in_distance_m')->nullable();
            $table->string('check_in_photo_path')->nullable();

            $table->dateTime('check_out_at')->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_out_distance_m')->nullable();
            $table->string('check_out_photo_path')->nullable();

            // on_time | late | absent
            $table->string('status', 20)->default('on_time');
            $table->boolean('flag_out_of_radius')->default(false);
            $table->boolean('flag_missing_checkout')->default(false);
            // auto | pending | approved | rejected
            $table->string('approval_status', 20)->default('auto');
            $table->text('approval_note')->nullable();

            $table->timestamps();

            $table->unique(['employee_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
