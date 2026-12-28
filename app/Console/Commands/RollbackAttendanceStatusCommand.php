<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\AttendanceStatusAudit;
use Illuminate\Console\Command;

class RollbackAttendanceStatusCommand extends Command
{
    protected $signature = 'attendance:rollback-status 
                            {--employee_id= : ID karyawan tertentu (opsional)}
                            {--from= : Tanggal mulai (Y-m-d)}
                            {--to= : Tanggal akhir (Y-m-d)}
                            {--since= : Rollback perubahan sejak waktu tertentu (Y-m-d H:i:s)}
                            {--dry-run : Hanya tampilkan yang akan di-rollback tanpa menyimpan}';

    protected $description = 'Rollback perubahan status attendance berdasarkan audit log';

    public function handle(): int
    {
        $employeeId = $this->option('employee_id');
        $from = $this->option('from');
        $to = $this->option('to');
        $since = $this->option('since');
        $dryRun = $this->option('dry-run');

        // Query audit log
        $query = AttendanceStatusAudit::with('attendance.employee')
            ->orderBy('changed_at', 'desc');

        if ($since) {
            $query->where('changed_at', '>=', $since);
        }

        if ($employeeId) {
            $query->whereHas('attendance', function ($q) use ($employeeId) {
                $q->where('employee_id', $employeeId);
            });
        }

        if ($from) {
            $query->whereHas('attendance', function ($q) use ($from) {
                $q->whereDate('work_date', '>=', $from);
            });
        }

        if ($to) {
            $query->whereHas('attendance', function ($q) use ($to) {
                $q->whereDate('work_date', '<=', $to);
            });
        }

        $audits = $query->get();

        if ($audits->isEmpty()) {
            $this->warn('Tidak ada audit log yang ditemukan dengan kriteria tersebut.');
            return self::SUCCESS;
        }

        $this->info("Menemukan {$audits->count()} perubahan yang akan di-rollback...\n");

        $rolledBack = 0;
        $skipped = 0;

        foreach ($audits as $audit) {
            $attendance = $audit->attendance;
            
            if (!$attendance) {
                $skipped++;
                continue;
            }

            // Cek apakah status saat ini masih sama dengan new_status di audit
            if ($attendance->status !== $audit->new_status) {
                $this->warn(sprintf(
                    "[SKIP] %s - %s | Status sudah berubah lagi (Audit: %s, Sekarang: %s)",
                    $attendance->work_date->format('Y-m-d'),
                    $attendance->employee->name ?? 'Unknown',
                    $audit->new_status,
                    $attendance->status
                ));
                $skipped++;
                continue;
            }

            $oldStatusLabel = $audit->old_status === Attendance::STATUS_LATE ? 'Terlambat' : 'Tepat waktu';
            $newStatusLabel = $audit->new_status === Attendance::STATUS_LATE ? 'Terlambat' : 'Tepat waktu';

            $this->line(sprintf(
                "[%s] %s - %s | %s → %s (rollback)",
                $attendance->work_date->format('Y-m-d'),
                $audit->metadata['employee_code'] ?? 'N/A',
                $audit->metadata['employee_name'] ?? 'Unknown',
                $newStatusLabel,
                $oldStatusLabel
            ));

            if (!$dryRun) {
                // Rollback ke status lama
                $attendance->update(['status' => $audit->old_status]);
                
                // Record rollback ke audit
                AttendanceStatusAudit::create([
                    'attendance_id' => $attendance->id,
                    'old_status' => $audit->new_status,
                    'new_status' => $audit->old_status,
                    'changed_by' => 'command:rollback-status',
                    'reason' => 'Rollback dari audit ID: ' . $audit->id,
                    'metadata' => array_merge($audit->metadata ?? [], [
                        'rollback_from_audit_id' => $audit->id,
                        'rollback_at' => now()->format('Y-m-d H:i:s'),
                    ]),
                    'changed_at' => now(),
                ]);
                
                // Hapus audit log yang di-rollback (opsional, bisa dikomentari jika ingin tetap simpan)
                // $audit->delete();
            }

            $rolledBack++;
        }

        $this->newLine();
        $this->info("=== HASIL ===");
        $this->info("✓ Di-rollback: {$rolledBack}");
        
        if ($skipped > 0) {
            $this->warn("⚠ Dilewati: {$skipped}");
        }

        if ($dryRun) {
            $this->newLine();
            $this->comment("Ini adalah DRY RUN. Jalankan tanpa --dry-run untuk menyimpan perubahan.");
        }

        return self::SUCCESS;
    }
}
