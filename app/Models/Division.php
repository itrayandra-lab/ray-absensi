<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Divisi, mis. Produksi, Marketing, Keuangan. */
class Division extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
