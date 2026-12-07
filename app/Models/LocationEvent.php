<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Lokasi absen khusus: semua karyawan boleh absen di cabang ini selama rentang tanggal event. */
class LocationEvent extends Model
{
    protected $fillable = ['name', 'branch_id', 'start_date', 'end_date', 'created_by'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeOn(Builder $query, Carbon $date): Builder
    {
        return $query->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString());
    }

    /** @return Collection<int, Branch> */
    public static function branchesOn(Carbon $date): Collection
    {
        return static::with('branch')->on($date)->get()->pluck('branch')->filter()->unique('id')->values();
    }}
