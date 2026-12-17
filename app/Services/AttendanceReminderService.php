<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\CutoffReminderNotification;
use App\Notifications\MissingCheckoutEscalationNotification;
use App\Notifications\MissingPunchNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Pengingat otomatis absen bolong.
 * - Karyawan: H+1 setelah hari kerja jika Work On atau Work Off tidak tercatat.
 * - Admin: beberapa hari sebelum cut-off payroll, jika masih ada absen tanpa Work Off di periode berjalan.
 */
class AttendanceReminderService
{
    /** Cut-off terakhir yang sudah lewat (atau hari ini). Contoh: cut-off 25, hari ini 4 Des → 25 Nov. */
    public static function lastCutoff(Carbon $today): Carbon
    {
        $cutoff = self::cutoffIn($today->copy()->startOfMonth());

        return $today->lt($cutoff) ? self::cutoffIn($today->copy()->subMonthNoOverflow()->startOfMonth()) : $cutoff;
    }

    /** Cut-off berikutnya, termasuk hari ini. Contoh: cut-off 25, hari ini 4 Des → 25 Des. */
    public static function nextCutoff(Carbon $today): Carbon
    {
        $cutoff = self::cutoffIn($today->copy()->startOfMonth());

        return $today->gt($cutoff) ? self::cutoffIn($today->copy()->addMonthNoOverflow()->startOfMonth()) : $cutoff;
    }

    /** Tanggal cut-off di bulan yang ditunjuk (dibatasi jumlah hari di bulan itu). */
    private static function cutoffIn(Carbon $monthStart): Carbon
    {
        $day = min(AppSetting::cutoffDay(), $monthStart->daysInMonth);

        return $monthStart->copy()->day($day)->startOfDay();
    }

    /** Kirim pengingat ke karyawan untuk hari kerja kemarin yang belum lengkap. Mengembalikan jumlah notifikasi. */
    public function remindEmployees(Carbon $today): int
    {
        $date = $today->copy()->subDay()->startOfDay();
        $sent = 0;

        Employee::with(['user', 'workSchedule', 'company', 'branch'])
            ->where('status', Employee::STATUS_ACTIVE)
            ->whereNotNull('user_id')
            ->whereNotNull('work_schedule_id')
            ->chunkById(200, function ($employees) use ($date, &$sent) {
                foreach ($employees as $employee) {
                    $missing = $this->missingPunches($employee, $date);
                    if ($missing === []) {
                        continue;
                    }

                    $key = 'punch:'.$date->toDateString().':'.$employee->id;
                    if ($employee->user->notifications()->where('data->key', $key)->exists()) {
                        continue;
                    }

                    if ($this->notifySafely($employee->user, new MissingPunchNotification($key, $date, $missing))) {
                        $sent++;
                    }
                }
            });

        return $sent;
    }

    /** Hari libur nasional/cabang, dinas, atau izin/cuti/sakit yang disetujui: karyawan tidak perlu absen. */
    public function isOffDuty(Employee $employee, Carbon $date): bool
    {
        if (Holiday::isHoliday($date, $employee->homeBranch()?->id)) {
            return true;
        }

        $onTrip = BusinessTrip::where('employee_id', $employee->id)->where('status', 'approved')->get()
            ->contains(fn ($t) => $t->coversDate($date));
        $onLeave = LeaveRequest::where('employee_id', $employee->id)->where('status', 'approved')->get()
            ->contains(fn ($l) => $l->coversDate($date));

        return $onTrip || $onLeave;
    }

    /** @return list<string> 'masuk' dan/atau 'pulang' yang tidak tercatat pada tanggal itu. */
    private function missingPunches(Employee $employee, Carbon $date): array
    {
        if (! $employee->isEnrolled() || ! $employee->workSchedule->dayRule($date->dayOfWeekIso)) {
            return [];
        }
        if ($this->isOffDuty($employee, $date)) {
            return [];
        }

        $attendance = Attendance::where('employee_id', $employee->id)->whereDate('work_date', $date->toDateString())->first();

        $missing = [];
        if (! $attendance?->check_in_at) {
            $missing[] = 'masuk';
        } elseif (! $attendance->check_out_at) {
            $missing[] = 'pulang';
        }

        return $missing;
    }

    /**
     * Eskalasi ke admin: absen tanpa Work Off yang sudah lewat 2 hari dan masih belum diselesaikan.
     * Admin cabang hanya menerima hitungan di cabangnya. Mengembalikan jumlah notifikasi.
     */
    public function escalateMissingCheckouts(Carbon $today): int
    {
        $cutoffDate = $today->copy()->startOfDay()->subDays(2)->toDateString();
        $overdue = Attendance::where('flag_missing_checkout', true)->whereDate('work_date', '<=', $cutoffDate);

        $sent = 0;
        User::permission('attendance.review')->get()->each(function (User $admin) use ($overdue, $today, &$sent) {
            $count = $admin->hasAllBranchAccess()
                ? (clone $overdue)->count()
                : ($admin->branch_id ? (clone $overdue)->where('branch_id', $admin->branch_id)->count() : 0);

            if ($count === 0) {
                return;
            }

            $key = 'escalation:'.$today->toDateString().':'.$admin->id;
            if ($admin->notifications()->where('data->key', $key)->exists()) {
                return;
            }

            if ($this->notifySafely($admin, new MissingCheckoutEscalationNotification($key, $count))) {
                $sent++;
            }
        });

        return $sent;
    }

    /**
     * Kirim pengingat ke admin jika berada dalam rentang beberapa hari sebelum cut-off.
     * Admin cabang hanya menerima hitungan absen di cabangnya. Mengembalikan jumlah notifikasi.
     */
    public function remindAdmins(Carbon $today): int
    {
        $next = self::nextCutoff($today);
        $daysLeft = (int) $today->copy()->startOfDay()->diffInDays($next, false);
        if ($daysLeft < 1 || $daysLeft > (int) config('attendance.cutoff_reminder_days')) {
            return 0;
        }

        $last = self::lastCutoff($today);
        $missing = Attendance::where('flag_missing_checkout', true)
            ->whereDate('work_date', '>', $last->toDateString())
            ->whereDate('work_date', '<=', $next->toDateString());

        $sent = 0;
        User::permission('attendance.review')->get()->each(function (User $admin) use ($missing, $next, $today, $daysLeft, &$sent) {
            $count = $admin->hasAllBranchAccess()
                ? (clone $missing)->count()
                : ($admin->branch_id ? (clone $missing)->where('branch_id', $admin->branch_id)->count() : 0);

            if ($count === 0) {
                return;
            }

            $key = 'cutoff:'.$next->toDateString().':'.$today->toDateString().':'.$admin->id;
            if ($admin->notifications()->where('data->key', $key)->exists()) {
                return;
            }

            if ($this->notifySafely($admin, new CutoffReminderNotification($key, $next, $daysLeft, $count))) {
                $sent++;
            }
        });

        return $sent;
    }

    /**
     * Kirim notifikasi. Kegagalan (mis. SMTP Gmail) dicatat dan tidak menghentikan pengiriman ke user lain.
     * Notifikasi di dalam aplikasi tetap tersimpan lebih dulu, karena kanal database dijalankan sebelum email.
     */
    private function notifySafely(User $user, $notification): bool
    {
        try {
            $user->notify($notification);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Pengingat absen gagal dikirim', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
