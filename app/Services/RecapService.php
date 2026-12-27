<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Illuminate\Support\Carbon;

/**
 * Rekap bulanan per karyawan.
 * - Hari kerja dihitung dari template jam kerja karyawan.
 * - Hari libur (nasional atau cabang) tidak dihitung sebagai hari kerja.
 * - Hari kerja tanpa absen dihitung alpha, kecuali saat dinas atau izin/cuti/sakit yang disetujui.
 */
class RecapService
{
    public function monthlyRecap(string $month, ?int $branchId = null): array
    {
        // $month = label periode payroll: cut-off 25 berarti Desember = 26 Nov sampai 25 Des
        [$start, $end] = AttendanceDetailService::period(Carbon::createFromFormat('Y-m', $month)->startOfMonth());
        $today = now()->startOfDay();
        $lastCounted = $end->lt($today) ? $end : $today->copy()->subDay();

        // Hanya karyawan yang sudah diatur cabang dan jam kerjanya
        // Karyawan yang sudah siap absen; filter cabang mengikuti cabang absen karyawan
        $employees = Employee::with(['company', 'division', 'branch', 'workSchedule', 'position'])
            ->whereNotNull('work_schedule_id')
            ->get()
            ->filter(fn ($e) => $e->isEnrolled() && (! $branchId || $e->allowedBranches()->contains('id', $branchId)))
            ->sortBy(fn ($e) => $e->name)
            ->values();

        $attendances = Attendance::whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get()
            ->groupBy('employee_id');

        // Total jam lembur yang disetujui per karyawan pada bulan ini
        $overtimeHours = OvertimeRequest::approvedBetween($start->toDateString(), $end->toDateString())
            ->get()
            ->groupBy('employee_id')
            ->map(fn ($rows) => round((float) $rows->sum('hours'), 2));

        $holidays = Holiday::whereBetween('date', [$start->toDateString(), $end->toDateString()])->get();
        $trips = BusinessTrip::where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('employee_id');
        $leaves = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('employee_id');

        return $employees->map(function (Employee $employee) use ($attendances, $holidays, $trips, $leaves, $start, $lastCounted, $overtimeHours) {
            $records = $attendances->get($employee->id, collect());
            $schedule = $employee->workSchedule;
            $employeeTrips = $trips->get($employee->id, collect());
            $employeeLeaves = $leaves->get($employee->id, collect());

            $workDays = 0;
            $alpha = 0;
            $dinas = 0;
            $leave = 0;
            for ($day = $start->copy(); $day->lte($lastCounted); $day->addDay()) {
                if (! $schedule->isWorkDay($day->dayOfWeekIso)) {
                    continue;
                }
                $isHoliday = $holidays->contains(fn ($h) => $h->date->isSameDay($day)
                    && ($h->branch_id === null || $h->branch_id === $employee->homeBranch()?->id));
                if ($isHoliday) {
                    continue;
                }

                $workDays++;
                if ($records->contains(fn ($a) => $a->work_date->isSameDay($day))) {
                    continue;
                }
                if ($employeeTrips->contains(fn ($t) => $t->coversDate($day))) {
                    $dinas++;
                } elseif ($employeeLeaves->contains(fn ($l) => $l->coversDate($day))) {
                    $leave++;
                } else {
                    $alpha++;
                }
            }

            return [
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->name,
                'company' => $employee->company_name ?? '-',
                'branch' => $employee->homeBranch()?->name ?? '-',
                'division' => $employee->division_name ?? '-',
                'position' => $employee->position?->name ?? '-',
                'schedule' => $schedule->name,
                'work_days' => $workDays,
                'present' => $records->whereNotNull('check_in_at')->count(),
                'on_time' => $records->where('status', Attendance::STATUS_ON_TIME)->count(),
                'late' => $records->where('status', Attendance::STATUS_LATE)->count(),
                'dinas' => $dinas,
                'leave' => $leave,
                'alpha' => $alpha,
                'overtime_hours' => (float) ($overtimeHours->get($employee->id) ?? 0),
                'out_of_radius' => $records->where('flag_out_of_radius', true)->count(),
                'missing_checkout' => $records->where('flag_missing_checkout', true)->count(),
                'pending_review' => $records->where('approval_status', Attendance::APPROVAL_PENDING)->count(),
            ];
        })->values()->all();
    }

    /**
     * Rekap di luar jam kerja per karyawan: total hari dinas, izin/cuti/sakit (per jenis),
     * dan lembur yang disetujui dalam satu periode payroll. Hari dihitung kalender
     * (terpotong periode), dan hanya karyawan yang punya aktivitas yang dikembalikan.
     */
    public function outsideWorkRecap(string $month, ?int $branchId = null): array
    {
        [$start, $end] = AttendanceDetailService::period(Carbon::createFromFormat('Y-m', $month)->startOfMonth());

        $employees = Employee::with(['company', 'division', 'branch', 'workSchedule', 'position'])
            ->whereNotNull('work_schedule_id')
            ->get()
            ->filter(fn ($e) => $e->isEnrolled() && (! $branchId || $e->allowedBranches()->contains('id', $branchId)))
            ->sortBy(fn ($e) => $e->name)
            ->values();

        $trips = BusinessTrip::where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()->groupBy('employee_id');
        $leaves = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()->groupBy('employee_id');
        $overtimes = OvertimeRequest::approvedBetween($start->toDateString(), $end->toDateString())
            ->get()->groupBy('employee_id');

        // Tanggal unik dalam periode yang dicakup rentang [from, to] (terpotong batas periode)
        $coveredDates = function (Carbon $from, Carbon $to) use ($start, $end): array {
            $dates = [];
            for ($d = max($from->copy()->startOfDay(), $start->copy()); $d->lte(min($to->copy()->startOfDay(), $end)); $d->addDay()) {
                $dates[] = $d->toDateString();
            }

            return $dates;
        };

        return $employees->map(function (Employee $employee) use ($trips, $leaves, $overtimes, $coveredDates) {
            $employeeTrips = $trips->get($employee->id, collect());
            $dinasDates = collect($employeeTrips)->flatMap(fn ($t) => $coveredDates($t->start_date, $t->end_date))->unique();

            $employeeLeaves = $leaves->get($employee->id, collect());
            $leaveDatesByType = collect(LeaveRequest::TYPES)->keys()->mapWithKeys(function (string $type) use ($employeeLeaves, $coveredDates) {
                $dates = $employeeLeaves->where('type', $type)
                    ->flatMap(fn ($l) => $coveredDates($l->start_date, $l->end_date))->unique();

                return [$type.'_days' => $dates->count()];
            });
            $leaveDates = $employeeLeaves->flatMap(fn ($l) => $coveredDates($l->start_date, $l->end_date))->unique();

            $employeeOvertimes = $overtimes->get($employee->id, collect());

            return [
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->name,
                'company' => $employee->company_name ?? '-',
                'branch' => $employee->homeBranch()?->name ?? '-',
                'division' => $employee->division_name ?? '-',
                'position' => $employee->position?->name ?? '-',
                'schedule' => $employee->workSchedule?->name,
                'dinas_days' => $dinasDates->count(),
                'dinas_trips' => $employeeTrips->count(),
                'leave_days' => $leaveDates->count(),
                ...$leaveDatesByType->all(),
                'overtime_count' => $employeeOvertimes->count(),
                'overtime_hours' => round((float) $employeeOvertimes->sum('hours'), 2),
                // Daftar pengajuan pada periode ini, untuk tautan ke halaman detail pengajuan
                'trip_submissions' => $employeeTrips->map(fn ($t) => [
                    'id' => $t->id, 'start_date' => $t->start_date->toDateString(), 'end_date' => $t->end_date->toDateString(), 'destination' => $t->destination,
                ])->values()->all(),
                'leave_submissions' => $employeeLeaves->map(fn ($l) => [
                    'id' => $l->id, 'type' => $l->type, 'start_date' => $l->start_date->toDateString(), 'end_date' => $l->end_date->toDateString(),
                ])->values()->all(),
                'overtime_submissions' => $employeeOvertimes->map(fn ($o) => [
                    'id' => $o->id, 'work_date' => $o->work_date->toDateString(), 'hours' => (float) $o->hours, 'spl_number' => $o->spl_number,
                ])->values()->all(),
            ];
        })->filter(fn ($r) => $r['dinas_days'] > 0 || $r['leave_days'] > 0 || $r['overtime_count'] > 0)
            ->values()->all();
    }
}
