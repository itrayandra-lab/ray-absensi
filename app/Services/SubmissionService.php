<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLock;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\SubmissionDecidedNotification;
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
        // Pengajuan yang masuk sebelum kunci terakhir tetap diproses (approval yang sudah berjalan)
        if (AttendanceLock::blocks($correction->work_date, $correction->created_at)) {
            throw ValidationException::withMessages([
                'correction' => 'Tanggal ini sudah dikunci. Pengajuan absen tidak bisa disetujui lagi.',
            ]);
        }

        $employee = $correction->employee;
        $date = $correction->work_date->toDateString();
        $schedule = $employee->workSchedule;
        $rule = $schedule?->dayRule($correction->work_date->dayOfWeekIso);

        // whereDate: kolom tanggal bisa tersimpan dengan jam (00:00:00) tergantung driver database
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', $date)
            ->first() ?? new Attendance(['employee_id' => $employee->id, 'work_date' => $date]);
        // Cabang diambil dari cabang utama karyawan (bisa diturunkan dari perusahaan).
        // Kolom branch_id wajib diisi, jadi tanpa cabang koreksi ditolak dengan pesan jelas.
        $attendance->branch_id = $attendance->branch_id ?: $employee->homeBranch()?->id;
        if (! $attendance->branch_id) {
            throw ValidationException::withMessages([
                'correction' => 'Karyawan belum punya cabang absen. Atur cabang atau perusahaannya dulu.',
            ]);
        }

        // Jam pulang tanpa jam masuk tidak boleh masuk data: karyawan yang lupa Work On harus mengajukan keduanya
        if ($correction->claimed_check_out && ! $correction->claimed_check_in && ! $attendance->check_in_at) {
            throw ValidationException::withMessages([
                'correction' => 'Jam pulang tidak bisa disetujui tanpa jam masuk. Minta karyawan mengajukan tipe "keduanya".',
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
        $attendance->approval_note = 'Pengajuan absen disetujui: '.$correction->reason.($note ? ' ('.$note.')' : '');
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

            // SPL terbit otomatis saat lembur disetujui
            $spl = $type === 'overtime' && $decision === 'approved' ? $this->nextSplNumber(now()) : null;

            $locked->update(array_filter([
                'status' => $status,
                'reviewed_by' => $reviewer->id,
                'reviewed_note' => $note,
                'reviewed_at' => now(),
                'spl_number' => $spl,
            ], fn ($v) => $v !== null));
        });

        $model->employee?->user?->notify(new SubmissionDecidedNotification($type, $model->getKey(), $decision === 'approved', $note));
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

    /** Nomor SPL: urut 2 digit yang reset tiap bulan, format NN/SPL/bulan romawi/tahun. */
    private function nextSplNumber(Carbon $date): string
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$date->month - 1];
        $suffix = '/SPL/'.$roman.'/'.$date->year;
        // shortcut: hitung ulang dari jumlah SPL bulan itu, tanpa kunci. Dua persetujuan bersamaan bisa bentrok di unique index.
        $count = OvertimeRequest::where('spl_number', 'like', '%'.$suffix)->count();

        return str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT).$suffix;
    }
}
