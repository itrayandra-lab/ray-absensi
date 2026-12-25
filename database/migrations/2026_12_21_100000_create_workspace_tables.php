<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ruang Kerja: level jabatan (parent), jurnal kerja, dan tugas. Permission ada di migrasi berikutnya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('name')->constrained('positions')->nullOnDelete();
        });

        Schema::create('worklogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->text('activity');
            $table->text('result')->nullable();
            $table->text('issue')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('assigned_by')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('assigned_to')->constrained('employees')->cascadeOnDelete();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('todo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('worklogs');
        Schema::table('positions', fn (Blueprint $table) => $table->dropConstrainedForeignId('parent_id'));
    }
};
