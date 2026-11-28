<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Pengajuan izin, cuti, atau sakit. */
class LeaveRequest extends Model
{
    public const TYPES = ['cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit'];

    protected $fillable = [
        'employee_id', 'type', 'start_date', 'end_date', 'reason', 'attachment_path',
        'status', 'reviewed_by', 'reviewed_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function coversDate(Carbon $date): bool
    {
        return $this->status === 'approved'
            && $date->betweenIncluded($this->start_date->copy()->startOfDay(), $this->end_date->copy()->endOfDay());
    }
}
