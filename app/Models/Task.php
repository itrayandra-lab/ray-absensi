<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tugas yang diberikan atasan ke bawahan. Sub-tugas memakai parent_id. */
class Task extends Model
{
    public const STATUSES = ['todo' => 'Belum', 'in_progress' => 'Dikerjakan', 'done' => 'Selesai'];

    protected $fillable = ['parent_id', 'title', 'description', 'assigned_by', 'assigned_to', 'due_date', 'status'];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
