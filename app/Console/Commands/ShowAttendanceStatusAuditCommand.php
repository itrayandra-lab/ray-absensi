<?php

namespace App\Console\Commands;

use App\Models\AttendanceStatusAudit;
use Illuminate\Console\Command;

class ShowAttendanceStatusAuditCommand extends Command
{
    protected $signature = 'attendance:show-audit 
                            {--employee_id= : ID karyawan tertentu (opsional)}
                            {--from= : Tanggal mulai (Y-m-d)}
                            {--to= : Tanggal akhir (Y-m-d)}
                            {--limit=50 : Jumlah record yang ditampilkan}';

    protected $description = 'Tampilkan history perubahan status attendance';

    public function handle(): int
    {
        $employeeId = $this->option('employee_id');
        $from = $this->option('from');
        $to = $this->option('to');
        $limit = (int) $this->option('limit');

        $query = AttendanceStatusAudit::with('attendance.employee')
            ->orderBy('changed_at', 'desc');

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

        $audits = $query->limit($limit)->get();

        if ($audits->isEmpty()) {
            $this->warn('Tidak ada audit log yang ditemukan.');
            return self::SUCCESS;
        }

        $this->info("Menampilkan {$audits->count()} perubahan terakhir:\n");

        $headers = ['ID', 'Tanggal', 'Karyawan', 'Check-in', 'Status Lama', 'Status Baru', 'Oleh', 'Waktu Perubahan'];
        $rows = [];

        foreach ($audits as $audit) {
            $attendance = $audit->attendance;
            $metadata = $audit->metadata ?? [];
            
            $oldLabel = $audit->old_status === 'late' ? 'Terlambat' : 'Tepat waktu';
            $newLabel = $audit->new_status === 'late' ? 'Terlambat' : 'Tepat waktu';
            
            $rows[] = [
                $audit->id,
                $metadata['work_date'] ?? '-',
                $metadata['employee_name'] ?? 'Unknown',
                $metadata['check_in_at'] ?? '-',
                $oldLabel,
                $newLabel,
                $audit->changed_by,
                $audit->changed_at->format('Y-m-d H:i:s'),
            ];
        }

        $this->table($headers, $rows);

        return self::SUCCESS;
    }
}
