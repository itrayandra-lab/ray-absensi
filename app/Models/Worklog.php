<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jurnal kerja harian: aktivitas, hasil, dan kendala. */
class Worklog extends Model
{
    protected $fillable = ['employee_id', 'work_date', 'activity', 'result', 'issue', 'notes'];

    protected function casts(): array
    {
        return ['work_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
