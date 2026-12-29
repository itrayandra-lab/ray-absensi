<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLock;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Illuminate\Support\Carbon;

/**
 * Rincian absensi per hari satu karyawan dalam satu periode.
 *
 * Aturan payroll:
 * - Kehadiran (status utama per hari) dan ketepatan (tepat waktu/terlambat) dipisah.
 * - Hari kerja dengan absen dihitung 1 kali harian.
 * - Hari libur atau di luar jadwal dengan absen dihitung 2 kali harian jika durasi kerja minimal 7 jam, selain itu 1 kali.
 * - Istirahat tidak dipotong. Datang lebih awal tidak dihitung lembur.
 * - Jam lembur hanya dari pengajuan lembur yang disetujui (jam selesai dikurangi jam mulai), bukan dari absen.
 */
class AttendanceDetailService
{
    /** Durasi minimal (jam) di hari libur agar dihitung 2 kali harian. */
    private const DOUBLE_PAY_MIN_HOURS = 7;

    /** Periode payroll untuk label bulan: cut-off 25 berarti 26 bulan lalu sampai 25 bulan label. */
    public static function period(Carbon $label): array
    {
        $cutoff = AppSetting::cutoffDay();

        return [
            $label->copy()->subMonthNoOverflow()->startOfMonth()->addDays($cutoff),
            $label->copy()->startOfMonth()->addDays($cutoff - 1),
        ];
    }

    /** Label bulan periode untuk sebuah tanggal: tanggal setelah cut-off masuk bulan berikutnya. */
    public static function periodLabel(Carbon $date): Carbon
    {
        $cutoff = AppSetting::cutoffDay();

        return ($date->day > $cutoff ? $date->copy()->addMonthNoOverflow() : $date->copy())->startOfMonth();
    }

    /**
     * @return array{days: list<array<string, mixed>>, summary: array<string, int|float>}
     */
    public function build(Employee $employee, Carbon $start, string $filter, ?Carbon $end = null, bool $includeFuture = false): array
    {
        $end ??= $start->copy()->endOfMonth();
        $today = now()->startOfDay();
        // Default: hanya sampai hari ini. $includeFuture (halaman detail report admin):
        // tampilkan semua tanggal dalam periode, masa depan berlabel Belum absen dan tidak ikut ringkasan.
        $last = $includeFuture ? $end : ($end->lt($today) ? $end : $today);

        $records = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->get()
            ->keyBy(fn ($a) => $a->work_date->toDateString());

        // Pengajuan koreksi terakhir per tanggal (pending/rejected), untuk membedakan tanggal yang sudah dan belum diajukan
        $corrections = AttendanceCorrection::where('employee_id', $employee->id)->whereIn('status', ['pending', 'rejected'])
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->orderBy('id')->get()
            ->keyBy(fn ($c) => $c->work_date->toDateString());

        $holidays = Holiday::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->forBranch($employee->homeBranch()?->id)
            ->get()
            ->keyBy(fn ($h) => $h->date->toDateString());

        $trips = BusinessTrip::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())->get();

        $leaves = LeaveRequest::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())->get();

        // Lembur yang disetujui, dikelompokkan per tanggal
        $overtimes = OvertimeRequest::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->get()
            ->groupBy(fn ($o) => $o->work_date->toDateString());

        $schedule = $employee->workSchedule;
        $days = [];
        $summary = [
            'hadir' => 0, 'hadir_kerja' => 0, 'hadir_libur' => 0, 'terlambat' => 0, 'tepat' => 0, 'dinas' => 0, 'izin' => 0, 'cuti' => 0, 'sakit' => 0, 'tanpa' => 0,
            'libur' => 0, 'tidak_masuk' => 0, 'tidak_pulang' => 0,
            'payroll' => 0, 'lembur_jam' => 0.0,
        ];

        $submissionMin = now()->subMonths(config('attendance.submission_back_months'))->startOfDay();

        // Terbaru di atas
        for ($d = $last->copy(); $d->gte($start); $d->subDay()) {
            $key = $d->toDateString();
            $record = $records->get($key);
            $holiday = $holidays->get($key);
            $rule = $schedule?->dayRule($d->dayOfWeekIso);
            $trip = $trips->first(fn ($t) => $t->coversDate($d));
            $leave = $leaves->first(fn ($l) => $l->coversDate($d));
            $hasPunch = (bool) ($record?->check_in_at || $record?->check_out_at);
            $offDay = (bool) $holiday || ! $rule;
            // Hari dinas adalah hari yang tercakup trip approved, meskipun karyawan tetap
            // check-in (mis. data impor berstatus on_time) — sama seperti rekap outside.
            $isDinas = (bool) $trip || ($hasPunch && $record->status === Attendance::STATUS_DINAS);

            [$kehadiran, $tone] = match (true) {
                $isDinas => ['Dinas', 'sky'],
                (bool) $leave => [LeaveRequest::TYPES[$leave->type] ?? 'Izin', 'violet'],
                $hasPunch && $offDay => ['Hadir · libur', 'indigo'],
                $hasPunch => ['Hadir', 'emerald'],
                (bool) $holiday => ['Libur · '.$holiday->name, 'slate'],
                ! $rule => ['Libur', 'slate'],
                $d->isSameDay($today) => ['Belum absen', 'amber'],
                $d->gt($today) => ['Belum absen', 'amber'],
                default => ['Tidak Hadir', 'rose'],
            };

            // Ketepatan hanya untuk hari hadir biasa (bukan dinas/cuti/izin/sakit)
            $ketepatan = $hasPunch && ! $isDinas && ! $leave
                ? ($record->status === Attendance::STATUS_LATE ? 'Terlambat' : 'Tepat waktu')
                : null;

            $duration = ($record?->check_in_at && $record?->check_out_at)
                ? round($record->check_in_at->diffInMinutes($record->check_out_at) / 60, 2)
                : null;

            // Payroll: hari kerja 1 kali; hari libur 2 kali jika durasi minimal 7 jam, selain itu 1 kali
            $payroll = match (true) {
                ! $hasPunch => 0,
                $offDay && $duration !== null && $duration >= self::DOUBLE_PAY_MIN_HOURS => 2,
                default => 1,
            };

            $ot = $overtimes->get($key, collect());
            
            // Hitung jam lembur berdasarkan aturan overtime calculation (hanya jika ada pengajuan)
            $otHours = 0.0;
            if ($ot->isNotEmpty()) {
                $otHours = $this->overtimeHours($record, $d, $ot);
            }

            if ($record?->check_in_at) {
                $summary['hadir']++;
                ($offDay) ? $summary['hadir_libur']++ : $summary['hadir_kerja']++;
                if (! $isDinas && ! $leave) {
                    ($record->status === Attendance::STATUS_LATE) ? $summary['terlambat']++ : $summary['tepat']++;
                }
            }
            if ($offDay && ! $d->gt($today)) {
                $summary['libur']++;
            }
            if ($record?->check_out_at && ! $record->check_in_at) {
                $summary['tidak_masuk']++;
            }
            if ($record?->check_in_at && ! $record->check_out_at && ! $d->isSameDay($today)) {
                $summary['tidak_pulang']++;
            }
            // Dinas/cuti/izin/sakit dihitung dari cakupan pengajuan approved, walau ada absen.
            if ($isDinas && ! $d->gt($today)) {
                $summary['dinas']++;
            }
            if ($leave && ! $d->gt($today)) {
                $summary['izin']++;
                if ($leave->type === 'cuti') {
                    $summary['cuti']++;
                } elseif ($leave->type === 'sakit') {
                    $summary['sakit']++;
                }
            }
            if (! $record?->check_in_at && ! $isDinas && ! $leave && $rule && ! $holiday && $d->lt($today)) {
                $summary['tanpa']++;
            }
            $summary['payroll'] += $payroll;
            $summary['lembur_jam'] += $otHours;

            $isNoPunch = ! $hasPunch && ! $holiday && ! $trip && ! $leave && $rule && $d->lt($today);

            // Tipe koreksi yang ditawarkan untuk hari yang lewat dan belum lengkap (masih dalam batas pengajuan, belum terkunci)
            $fixType = match (true) {
                $d->gte($today) || $d->lt($submissionMin) || AttendanceLock::blocks($d) => null,
                $isNoPunch => 'both',
                $hasPunch && ! $record->check_in_at => 'check_in',
                $hasPunch && ! $record->check_out_at => 'check_out',
                default => null,
            };

            $row = [
                'fixType' => $fixType,
                'correction' => $corrections->get($d->toDateString())?->status,
                'date' => $d->copy(),
                'attendance_id' => $record?->id,
                'label' => $kehadiran,
                'kehadiran' => $kehadiran,
                'ketepatan' => $ketepatan,
                'tone' => $tone,
                'in' => $record?->check_in_at?->format('H:i'),
                'out' => $record?->check_out_at?->format('H:i'),
                'duration' => $duration,
                'payroll' => $payroll,
                'ot_hours' => $otHours,
                'ot_in' => $ot->first()?->start_time ? substr($ot->first()->start_time, 0, 5) : null,
                'ot_out' => $ot->first()?->end_time ? substr($ot->first()->end_time, 0, 5) : null,
                'pending' => $record?->approval_status === Attendance::APPROVAL_PENDING,
                'hours' => $rule ? substr($rule->start_time, 0, 5).'–'.substr($rule->end_time, 0, 5) : null,
                'noPunch' => $isNoPunch,
                'hasPunch' => $hasPunch,
                'leave_type' => $leave?->type,
                'dinas' => $isDinas,
                'destination' => $trip?->destination,
                'trip_id' => $trip?->id,
                'leave_id' => $leave?->id,
                'overtime_id' => $ot->first()?->id,
                'spl_number' => $ot->first()?->spl_number,
            ];

            // Filter kartu ringkasan di halaman detail report: tiap key summary
            // hanya menampilkan hari yang ikut terhitung ke angka kartu itu.
            $keep = match ($filter) {
                'absen' => $hasPunch,
                'hadir' => (bool) $record?->check_in_at,
                'tidak_masuk' => (bool) $record?->check_out_at && ! $record?->check_in_at,
                'tanpa' => $isNoPunch,
                'hadir_kerja' => (bool) $record?->check_in_at && ! $offDay,
                'hadir_libur' => (bool) $record?->check_in_at && $offDay,
                'dinas' => $isDinas && ! $d->gt($today),
                'izin' => (bool) $leave && ! $d->gt($today),
                'cuti' => $leave?->type === 'cuti' && ! $d->gt($today),
                'sakit' => $leave?->type === 'sakit' && ! $d->gt($today),
                'terlambat' => (bool) $record?->check_in_at && ! $isDinas && ! $leave && $record->status === Attendance::STATUS_LATE,
                'tepat' => (bool) $record?->check_in_at && ! $isDinas && ! $leave && $record->status !== Attendance::STATUS_LATE,
                'tidak_pulang' => (bool) $record?->check_in_at && ! $record?->check_out_at && ! $d->isSameDay($today),
                'libur' => $offDay,
                'payroll' => $payroll > 0,
                'lembur', 'lembur_jam' => $otHours > 0,
                default => true,
            };
            if ($keep) {
                $days[] = $row;
            }
        }

        return ['days' => $days, 'summary' => $summary];
    }

    /**
     * Hitung jam lembur berdasarkan aturan overtime calculation.
     *
     * Logika:
     * - Hanya berlaku jika ada pengajuan lembur (OvertimeRequest) yang disetujui
     * - Jam mulai lembur ditentukan dari aturan:
     *   * Jika masuk TEPAT WAKTU (sebelum threshold): lembur mulai dari overtime_start_before
     *   * Jika masuk TERLAMBAT (sesudah threshold): lembur mulai dari overtime_start_after
     * - Jam selesai lembur dari check_out_at
     * - Durasi = jam selesai - jam mulai (dari aturan)
     *
     * Dipakai juga oleh log/Excel absensi agar angkanya sama dengan detail report.
     */
    public function overtimeHours(?Attendance $record, Carbon $date, $overtimeRequests, $setting = null): float
    {
        if (!$record || !$record->check_in_at || !$record->check_out_at) {
            // Jika tidak ada absen, gunakan jam dari pengajuan
            return round((float) $overtimeRequests->sum(fn ($o) => (float) $o->hours), 2);
        }

        // Ambil setting overtime calculation yang aktif (bisa di-inject untuk menghindari query berulang)
        $setting ??= \App\Models\Overtime\OvertimeCalculationRule::where('is_active', true)->first();
        if (!$setting) {
            // Jika tidak ada setting, gunakan jam dari pengajuan
            return round((float) $overtimeRequests->sum(fn ($o) => (float) $o->hours), 2);
        }

        // Parse waktu check-in
        $checkInTime = $record->check_in_at->format('H:i:s');
        $threshold = $setting->threshold_check_in->format('H:i:s');
        
        // Tentukan jam mulai lembur berdasarkan ketepatan masuk
        // Tepat waktu (sebelum threshold) -> overtime_start_before
        // Terlambat (sesudah threshold) -> overtime_start_after
        $overtimeStart = ($checkInTime < $threshold) 
            ? $setting->overtime_start_before->format('H:i:s')
            : $setting->overtime_start_after->format('H:i:s');

        // Jam selesai lembur dari check_out
        $checkOutTime = $record->check_out_at;
        $overtimeStartDt = Carbon::parse($date->format('Y-m-d') . ' ' . $overtimeStart);

        // Handle case jika check out melewati tengah malam
        if ($checkOutTime->format('H:i:s') < $overtimeStart) {
            $overtimeStartDt = $overtimeStartDt->subDay();
        }

        // Jika check_out lebih awal dari jam mulai lembur, tidak ada lembur
        if ($checkOutTime->lte($overtimeStartDt)) {
            return 0.0;
        }

        // Hitung durasi lembur (dalam jam)
        $overtimeMinutes = $overtimeStartDt->diffInMinutes($checkOutTime);
        
        return round($overtimeMinutes / 60, 2);
    }
}
