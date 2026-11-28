<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
