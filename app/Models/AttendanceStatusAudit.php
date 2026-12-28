<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log untuk perubahan status attendance.
 * Digunakan untuk tracking dan rollback jika diperlukan.
 */
class AttendanceStatusAudit extends Model
{
    public const UPDATED_AT = null;
    public const CREATED_AT = null; // Pakai changed_at saja

    protected $fillable = [
        'attendance_id',
        'old_status',
        'new_status',
        'changed_by',
        'reason',
        'metadata',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
