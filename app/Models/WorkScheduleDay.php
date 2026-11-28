<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aturan jam kerja untuk satu hari dalam template. */
class WorkScheduleDay extends Model
{
    protected $fillable = ['work_schedule_id', 'day_of_week', 'start_time', 'end_time'];

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }
}
