<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persetujuan pengajuan: koreksi absen, dinas, dan izin/cuti/sakit.
 */
class SubmissionService
{
    public function approveCorrection(AttendanceCorrection $correction, User $reviewer, ?string $note): void
    {
        $employee = $correction->employee;
        $date = $correction->work_date->toDateString();
        $schedule = $employee->workSchedule;
        $rule = $schedule?->dayRule($correction->work_date->dayOfWeekIso);

        $attendance = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'work_date' => $date,
        ]);
        // Cabang diambil dari cabang utama karyawan (bisa diturunkan dari perusahaan).
        // Kolom branch_id wajib diisi, jadi tanpa cabang koreksi ditolak dengan pesan jelas.
        $attendance->branch_id = $attendance->branch_id ?: $employee->homeBranch()?->id;
        if (! $attendance->branch_id) {
            throw ValidationException::withMessages([
                'correction' => 'Karyawan belum punya cabang absen. Atur cabang atau perusahaannya dulu.',
            ]);
        }

        if ($correction->claimed_check_in) {
            $checkIn = Carbon::parse($date.' '.$correction->claimed_check_in);
            $attendance->check_in_at = $checkIn;
            $attendance->status = Attendance::STATUS_ON_TIME;
            if ($rule) {
                $lateAfter = Carbon::parse($date.' '.$rule->start_time)->addMinutes($schedule->late_tolerance_minutes);
                $attendance->status = $checkIn->gt($lateAfter) ? Attendance::STATUS_LATE : Attendance::STATUS_ON_TIME;
            }
        }
        if ($correction->claimed_check_out) {
            $attendance->check_out_at = Carbon::parse($date.' '.$correction->claimed_check_out);
            $attendance->flag_missing_checkout = false;
        }

        $attendance->approval_status = Attendance::APPROVAL_APPROVED;
        $attendance->approval_note = 'Koreksi disetujui: '.$correction->reason.($note ? ' ('.$note.')' : '');
        $attendance->save();

        $correction->update([
            'status' => AttendanceCorrection::STATUS_APPROVED,
            'reviewed_by' => $reviewer->id,
            'reviewed_note' => $note,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Setujui atau tolak pengajuan. Hanya pengajuan yang masih menunggu yang bisa diputuskan,
     * supaya keputusan yang sudah ada tidak tertimpa.
     */
    public function decide(string $type, $model, User $reviewer, string $decision, ?string $note): void
    {
        $status = $decision === 'approved' ? 'approved' : 'rejected';

        DB::transaction(function () use ($type, $model, $reviewer, $decision, $note, $status) {
            // Kunci baris agar dua admin tidak memutuskan bersamaan
            $locked = $model->newQuery()->whereKey($model->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini sudah diputuskan sebelumnya.',
                ]);
            }

            if ($type === 'correction' && $decision === 'approved') {
                $this->approveCorrection($locked, $reviewer, $note);

                return;
            }

            $locked->update([
                'status' => $status,
                'reviewed_by' => $reviewer->id,
                'reviewed_note' => $note,
                'reviewed_at' => now(),
            ]);
        });
    }

    /** Apakah karyawan sedang izin/cuti/sakit (disetujui) pada tanggal ini. */
    public static function onLeave(Employee $employee, Carbon $date): bool
    {
        return LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->exists();
    }

    /** Apakah karyawan sedang dinas (disetujui) pada tanggal ini. */
    public static function onTrip(Employee $employee, Carbon $date): bool
    {
        return BusinessTrip::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->exists();
    }
}
