<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan lembur. Hanya yang disetujui yang dihitung ke total jam lembur. */
class OvertimeRequest extends Model
{
    protected $fillable = [
        'employee_id', 'work_date', 'start_time', 'end_time', 'hours', 'reason',
        'status', 'reviewed_by', 'reviewed_note', 'reviewed_at', 'spl_number',
    ];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'hours' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Lembur yang disetujui pada rentang tanggal (dipakai rekap bulanan). */
    public function scopeApprovedBetween(Builder $query, string $start, string $end): Builder
    {
        return $query->where('status', 'approved')->whereBetween('work_date', [$start, $end]);
    }
}
