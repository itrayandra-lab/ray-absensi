<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    public const STATUS_ON_TIME = 'on_time';
    public const STATUS_LATE = 'late';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_DINAS = 'dinas';

    public const APPROVAL_AUTO = 'auto';
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    protected $fillable = [
        'employee_id', 'branch_id', 'work_date',
        'check_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_distance_m', 'check_in_photo_path',
        'check_out_at', 'check_out_latitude', 'check_out_longitude', 'check_out_distance_m', 'check_out_photo_path',
        'status', 'flag_out_of_radius', 'flag_missing_checkout', 'approval_status', 'approval_note',
        'edited_by', 'edited_at', 'edit_reason',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_latitude' => 'float',
            'check_in_longitude' => 'float',
            'check_out_latitude' => 'float',
            'check_out_longitude' => 'float',
            'flag_out_of_radius' => 'boolean',
            'flag_missing_checkout' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Super admin yang terakhir mengubah log ini secara manual. */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}
