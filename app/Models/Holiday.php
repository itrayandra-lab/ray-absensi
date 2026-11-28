<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Hari libur nasional (branch_id null) atau khusus cabang. */
class Holiday extends Model
{
    protected $fillable = ['date', 'name', 'branch_id'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Libur yang berlaku untuk cabang tertentu: nasional atau khusus cabang itu. */
    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId));
    }

    public static function isHoliday(Carbon $date, ?int $branchId): bool
    {
        return static::whereDate('date', $date->toDateString())->forBranch($branchId)->exists();
    }
}
