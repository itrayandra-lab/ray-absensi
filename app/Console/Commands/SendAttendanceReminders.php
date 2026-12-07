<?php

namespace App\Console\Commands;

use App\Services\AttendanceReminderService;
use Illuminate\Console\Command;

/** Dijalankan tiap pagi: pengingat karyawan (H+1) dan pengingat admin (sebelum cut-off). */
class SendAttendanceReminders extends Command
{
    protected $signature = 'attendance:remind';

    protected $description = 'Kirim pengingat absen bolong ke karyawan dan admin';

    public function handle(AttendanceReminderService $service): int
    {
        $today = now();
        $employees = $service->remindEmployees($today);
        $admins = $service->remindAdmins($today);
        $escalations = $service->escalateMissingCheckouts($today);

        $this->info("Pengingat karyawan: {$employees}. Pengingat admin: {$admins}. Eskalasi: {$escalations}.");

        return self::SUCCESS;
    }
}
