<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jam kerja per hari dalam satu template. Setiap baris = satu hari kerja
 * dengan jam masuk dan jam pulang sendiri. Hari yang tidak ada baris = libur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained()->cascadeOnDelete();
            // ISO: 1 = Senin ... 7 = Minggu
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->unique(['work_schedule_id', 'day_of_week']);
        });

        // Salin jam lama: setiap hari di work_days memakai start/end yang sama
        foreach (DB::table('work_schedules')->get() as $schedule) {
            $days = json_decode((string) $schedule->work_days, true) ?: [];
            foreach ($days as $day) {
                DB::table('work_schedule_days')->insert([
                    'work_schedule_id' => $schedule->id,
                    'day_of_week' => (int) $day,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('work_schedules', function (Blueprint $table) {
            $table->dropColumn(['work_days', 'start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->json('work_days')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
        });

        // Kembalikan ke bentuk lama memakai jam hari pertama (perkiraan)
        foreach (DB::table('work_schedules')->get() as $schedule) {
            $rows = DB::table('work_schedule_days')->where('work_schedule_id', $schedule->id)->orderBy('day_of_week')->get();
            DB::table('work_schedules')->where('id', $schedule->id)->update([
                'work_days' => json_encode($rows->pluck('day_of_week')->values()),
                'start_time' => $rows->first()->start_time ?? '08:00:00',
                'end_time' => $rows->first()->end_time ?? '17:00:00',
            ]);
        }

        Schema::dropIfExists('work_schedule_days');
    }
};
