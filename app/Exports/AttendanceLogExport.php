<?php

namespace App\Exports;

use App\Models\Attendance;
use App\Models\BusinessTrip;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Overtime\OvertimeCalculationRule;
use App\Services\AttendanceDetailService;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Isi log absensi sesuai filter layar (satu baris per hari absen). */
class AttendanceLogExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(private Builder $query)
    {
    }

    public function headings(): array
    {
        return ['Tanggal', 'ID karyawan', 'Nama', 'Perusahaan', 'Cabang', 'Jadwal Masuk', 'Jam Masuk', 'Jadwal Pulang', 'Jam Pulang', 'Durasi Kerja', 'Jenis Hari', 'Jam Lembur (jam)', 'Izin / Cuti / Dinas', 'Status', 'Keterangan'];
    }

    public function array(): array
    {
        $logs = $this->query->get();
        if ($logs->isEmpty()) {
            return [];
        }

        // Izin, cuti, dan dinas yang sudah disetujui, dimuat sekali untuk semua baris
        $days = $logs->map(fn (Attendance $log) => $log->work_date->toDateString());
        $ids = $logs->pluck('employee_id')->unique();
        $leaves = LeaveRequest::whereIn('employee_id', $ids)->where('status', 'approved')
            ->whereDate('start_date', '<=', $days->max())->whereDate('end_date', '>=', $days->min())->get();
        $trips = BusinessTrip::whereIn('employee_id', $ids)->where('status', 'approved')
            ->whereDate('start_date', '<=', $days->max())->whereDate('end_date', '>=', $days->min())->get();

        // Lembur approved per karyawan+tanggal, dimuat sekali untuk semua baris
        $overtimeGroups = OvertimeRequest::whereIn('employee_id', $ids)->where('status', 'approved')
            ->whereDate('work_date', '>=', $days->min())->whereDate('work_date', '<=', $days->max())->get()
            ->groupBy(fn (OvertimeRequest $o) => $o->employee_id.'|'.$o->work_date->toDateString());

        $holidays = Holiday::whereDate('date', '>=', $days->min())->whereDate('date', '<=', $days->max())->get();
        $otCalc = new AttendanceDetailService();
        $activeOtRule = OvertimeCalculationRule::where('is_active', true)->first();

        return $logs->map(function (Attendance $log) use ($leaves, $trips, $overtimeGroups, $holidays, $otCalc, $activeOtRule) {
            $durasi = '';
            if ($log->check_in_at && $log->check_out_at && $log->check_out_at->gte($log->check_in_at)) {
                $menit = (int) $log->check_in_at->diffInMinutes($log->check_out_at);
                $durasi = intdiv($menit, 60).'j '.str_pad($menit % 60, 2, '0', STR_PAD_LEFT).'m';
            }

            $keterangan = collect([
                $log->flag_out_of_radius ? 'Di luar radius' : null,
                $log->flag_missing_checkout ? 'Lupa Work Off' : null,
                match ($log->approval_status) {
                    Attendance::APPROVAL_PENDING => 'Menunggu persetujuan',
                    Attendance::APPROVAL_REJECTED => 'Ditolak',
                    default => null,
                },
            ])->filter()->implode(', ');

            // Jadwal = jam kerja karyawan di tanggal itu; "Libur" kalau hari itu tidak ada jadwalnya
            $schedule = $log->employee->workSchedule;
            $rule = $schedule?->dayRule($log->work_date->dayOfWeekIso);
            $jadwalMasuk = $rule ? substr($rule->start_time, 0, 5) : ($schedule ? 'Libur' : '-');
            $jadwalPulang = $rule ? substr($rule->end_time, 0, 5) : ($schedule ? 'Libur' : '-');

            // Day off = hari libur (nasional/cabang absen) atau hari tanpa jadwal kerja; sama seperti detail report
            $isHoliday = $holidays->contains(fn (Holiday $h) => $h->date->isSameDay($log->work_date)
                && ($h->branch_id === null || $h->branch_id === $log->branch_id));
            $jenisHari = ! $schedule ? '-' : (($isHoliday || ! $rule) ? 'Day Off' : 'Hari Kerja');
            $otGroup = $overtimeGroups->get($log->employee_id.'|'.$log->work_date->toDateString());
            $jamLembur = null;
            if ($otGroup) {
                $jamLembur = $otCalc->overtimeHours($log, $log->work_date, $otGroup, $activeOtRule);
                $jamLembur = $jamLembur > 0 ? $jamLembur : null;
            }

            $izin = collect()
                ->merge($leaves->where('employee_id', $log->employee_id)
                    ->filter(fn (LeaveRequest $l) => $l->coversDate($log->work_date))
                    ->map(fn (LeaveRequest $l) => LeaveRequest::TYPES[$l->type] ?? $l->type))
                ->merge($trips->where('employee_id', $log->employee_id)
                    ->filter(fn (BusinessTrip $t) => $t->coversDate($log->work_date))
                    ->map(fn () => 'Dinas'))
                ->unique()
                ->implode(', ');

            return [
                $log->work_date->format('Y-m-d'),
                $log->employee->employee_code,
                $log->employee->name,
                $log->employee->company?->nama,
                $log->branch?->name,
                $jadwalMasuk,
                $log->check_in_at?->format('H:i'),
                $jadwalPulang,
                $log->check_out_at?->format('H:i'),
                $durasi,
                $jenisHari,
                $jamLembur,
                $izin,
                match ($log->status) {
                    Attendance::STATUS_LATE => 'Terlambat',
                    Attendance::STATUS_DINAS => 'Dinas',
                    default => 'Tepat waktu',
                },
                $keterangan,
            ];
        })->all();
    }

    public function title(): string
    {
        return 'Log Absensi';
    }
}
