<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan koreksi absen untuk tanggal sebelumnya (lupa atau terlewat). */
class AttendanceCorrection extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'employee_id', 'work_date', 'type', 'claimed_check_in', 'claimed_check_out',
        'reason', 'attachment_path', 'status', 'reviewed_by', 'reviewed_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
