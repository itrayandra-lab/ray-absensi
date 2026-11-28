<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Dinas luar kota. Selama masa yang disetujui, absen tidak dibatasi radius. */
class BusinessTrip extends Model
{
    protected $fillable = [
        'employee_id', 'start_date', 'end_date', 'destination', 'reason',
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
