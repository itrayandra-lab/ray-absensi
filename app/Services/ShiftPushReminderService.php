<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Push pengingat jam masuk untuk karyawan yang belum absen masuk:
 * 5 menit sebelum jam masuk, dan 5 menit sesudahnya.
 */
class ShiftPushReminderService
{
    public const OFFSET_MINUTES = 5;

    public function __construct(
        private readonly PushNotificationService $push,
        private readonly AttendanceReminderService $reminders,
    ) {
    }

    /** Dipanggil tiap menit. Mengembalikan jumlah karyawan yang dikirimi pengingat. */
    public function run(Carbon $now): int
    {
        $sent = 0;

        Employee::with(['user', 'workSchedule.days', 'branch', 'permittedBranches'])
            ->where('status', Employee::STATUS_ACTIVE)
            ->whereNotNull('user_id')
            ->whereNotNull('work_schedule_id')
            ->chunkById(200, function ($employees) use ($now, &$sent) {
                foreach ($employees as $employee) {
                    $rule = $employee->workSchedule->dayRule($now->dayOfWeekIso);
                    if (! $rule || ! $employee->isEnrolled()) {
                        continue;
                    }

                    $start = Carbon::parse($now->toDateString().' '.$rule->start_time, $now->timezone);
                    $time = $now->format('H:i');
                    if ($time === $start->copy()->subMinutes(self::OFFSET_MINUTES)->format('H:i')) {
                        $kind = 'before';
                    } elseif ($time === $start->copy()->addMinutes(self::OFFSET_MINUTES)->format('H:i')) {
                        $kind = 'after';
                    } else {
                        continue;
                    }

                    if ($this->reminders->isOffDuty($employee, $now)) {
                        continue;
                    }

                    $attendance = Attendance::where('employee_id', $employee->id)
                        ->whereDate('work_date', $now->toDateString())->first();
                    if ($attendance?->check_in_at) {
                        continue;
                    }

                    // Satu pengingat per karyawan per jenis per hari, walau perintah berjalan dua kali
                    if (! Cache::add("shift-push:{$now->toDateString()}:{$employee->id}:{$kind}", true, now()->addDay())) {
                        continue;
                    }

                    $jam = substr($rule->start_time, 0, 5);
                    [$title, $body] = $kind === 'before'
                        ? ['Jam masuk 5 menit lagi', "Jam masuk Anda pukul {$jam}. Jangan lupa absen masuk."]
                        : ['Anda belum absen masuk', "Jam masuk Anda pukul {$jam} sudah lewat 5 menit. Segera absen masuk."];

                    $this->push->send($title, $body, route('home'), [$employee->user_id]);
                    $sent++;
                }
            });

        return $sent;
    }
}
