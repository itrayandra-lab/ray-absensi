<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\AttendanceStatusAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RecalculateAttendanceStatusCommand extends Command
{
    protected $signature = 'attendance:recalculate-status 
                            {--employee_id= : ID karyawan tertentu (opsional)}
                            {--from= : Tanggal mulai (Y-m-d)}
                            {--to= : Tanggal akhir (Y-m-d)}
                            {--dry-run : Hanya tampilkan yang akan diubah tanpa menyimpan}';

    protected $description = 'Recalculate attendance status (on_time/late) berdasarkan toleransi di work schedule';

    public function handle(): int
    {
        $employeeId = $this->option('employee_id');
        $from = $this->option('from');
        $to = $this->option('to');
        $dryRun = $this->option('dry-run');

        $query = Attendance::with(['employee.workSchedule'])
            ->whereNotNull('check_in_at')
            ->whereIn('status', [Attendance::STATUS_ON_TIME, Attendance::STATUS_LATE]);

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        if ($from) {
            $query->whereDate('work_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('work_date', '<=', $to);
        }

        $attendances = $query->get();
        $this->info("Menemukan {$attendances->count()} record attendance yang akan diproses...\n");

        $updated = 0;
        $skipped = 0;
        $noSchedule = 0;

        foreach ($attendances as $attendance) {
            $employee = $attendance->employee;
            
            if (!$employee || !$employee->workSchedule) {
                $noSchedule++;
                continue;
            }

            $schedule = $employee->workSchedule;
            $rule = $schedule->dayRule($attendance->work_date->dayOfWeekIso);

            if (!$rule) {
                // Hari libur di jadwal
                $skipped++;
                continue;
            }

            // Hitung ulang status berdasarkan toleransi
            $lateAfter = Carbon::parse($attendance->work_date->format('Y-m-d').' '.$rule->start_time)
                ->addMinutes($schedule->late_tolerance_minutes);
            
            $newStatus = $attendance->check_in_at->gt($lateAfter) 
                ? Attendance::STATUS_LATE 
                : Attendance::STATUS_ON_TIME;

            if ($newStatus !== $attendance->status) {
                $oldStatusLabel = $attendance->status === Attendance::STATUS_LATE ? 'Terlambat' : 'Tepat waktu';
                $newStatusLabel = $newStatus === Attendance::STATUS_LATE ? 'Terlambat' : 'Tepat waktu';
                
                $this->line(sprintf(
                    "[%s] %s - %s | Masuk: %s, Batas: %s | %s → %s",
                    $attendance->work_date->format('Y-m-d'),
                    $employee->employee_code,
                    $employee->name,
                    $attendance->check_in_at->format('H:i'),
                    $lateAfter->format('H:i'),
                    $oldStatusLabel,
                    $newStatusLabel
                ));

                if (!$dryRun) {
                    $oldStatus = $attendance->status;
                    
                    // Update status
                    $attendance->update(['status' => $newStatus]);
                    
                    // Record ke audit log
                    AttendanceStatusAudit::create([
                        'attendance_id' => $attendance->id,
                        'old_status' => $oldStatus,
                        'new_status' => $newStatus,
                        'changed_by' => 'command:recalculate-status',
                        'reason' => 'Recalculate berdasarkan toleransi work schedule',
                        'metadata' => [
                            'employee_id' => $employee->id,
                            'employee_code' => $employee->employee_code,
                            'employee_name' => $employee->name,
                            'work_date' => $attendance->work_date->format('Y-m-d'),
                            'check_in_at' => $attendance->check_in_at->format('Y-m-d H:i:s'),
                            'work_schedule_id' => $schedule->id,
                            'work_schedule_name' => $schedule->name,
                            'start_time' => $rule->start_time,
                            'late_tolerance_minutes' => $schedule->late_tolerance_minutes,
                            'late_after' => $lateAfter->format('H:i:s'),
                        ],
                        'changed_at' => now(),
                    ]);
                }
                
                $updated++;
            } else {
                $skipped++;
            }
        }

        $this->newLine();
        $this->info("=== HASIL ===");
        $this->info("✓ Diubah: {$updated}");
        $this->info("− Sudah benar: {$skipped}");
        
        if ($noSchedule > 0) {
            $this->warn("⚠ Tidak ada work schedule: {$noSchedule}");
        }

        if ($dryRun) {
            $this->newLine();
            $this->comment("Ini adalah DRY RUN. Jalankan tanpa --dry-run untuk menyimpan perubahan.");
        }

        return self::SUCCESS;
    }
}
