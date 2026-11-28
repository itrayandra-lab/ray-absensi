<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Perusahaan. */
class Company extends Model
{
    public $timestamps = false;

    protected $fillable = ['holding_id', 'code', 'nama', 'address', 'email', 'phone'];

    public function holding(): BelongsTo
    {
        return $this->belongsTo(Holding::class);
    }

    /** Cabang yang menerima perusahaan ini. */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_company');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
