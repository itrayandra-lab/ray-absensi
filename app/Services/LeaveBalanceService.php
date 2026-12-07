<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use Illuminate\Support\Carbon;

/**
 * Saldo cuti tahunan. Hanya jenis "cuti" yang mengurangi saldo; izin dan sakit tidak.
 * Yang dihitung adalah hari kerja sesuai jam kerja karyawan, di luar hari libur.
 */
class LeaveBalanceService
{
    /** Jumlah hari cuti yang dipakai pada tahun itu (disetujui, dan opsional yang masih menunggu). */
    public function usedDays(Employee $employee, int $year, bool $includePending = true): int
    {
        $statuses = $includePending ? ['approved', 'pending'] : ['approved'];

        $leaves = LeaveRequest::where('employee_id', $employee->id)
            ->where('type', 'cuti')
            ->whereIn('status', $statuses)
            ->whereDate('start_date', '<=', "{$year}-12-31")
            ->whereDate('end_date', '>=', "{$year}-01-01")
            ->get();

        $jan1 = Carbon::create($year, 1, 1);
        $dec31 = Carbon::create($year, 12, 31);

        return $leaves->sum(function ($leave) use ($employee, $jan1, $dec31) {
            $start = $leave->start_date->gt($jan1) ? $leave->start_date->copy() : $jan1->copy();
            $end = $leave->end_date->lt($dec31) ? $leave->end_date->copy() : $dec31->copy();

            return $this->countDays($employee, $start, $end);
        });
    }

    public function remaining(Employee $employee, int $year): int
    {
        return max(0, (int) config('attendance.leave_quota_days') - $this->usedDays($employee, $year));
    }

    /** Hari kerja dalam rentang tanggal (inklusif) untuk karyawan ini. */
    public function countDays(Employee $employee, Carbon $start, Carbon $end): int
    {
        $schedule = $employee->workSchedule;
        $branchId = $employee->homeBranch()?->id;
        $count = 0;

        for ($day = $start->copy()->startOfDay(); $day->lte($end); $day->addDay()) {
            if ($schedule && ! $schedule->isWorkDay($day->dayOfWeekIso)) {
                continue;
            }
            if (Holiday::isHoliday($day, $branchId)) {
                continue;
            }
            $count++;
        }

        return $count;
    }
}
