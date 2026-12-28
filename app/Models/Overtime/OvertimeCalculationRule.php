<?php

namespace App\Models\Overtime;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OvertimeCalculationRule extends Model
{
    protected $fillable = [
        'name',
        'company_id',
        'branch_id',
        'threshold_check_in',
        'overtime_start_before',
        'overtime_start_after',
        'is_active',
        'description',
        'sort_order',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'branch_id' => 'integer',
        'threshold_check_in' => 'datetime:H:i:s',
        'overtime_start_before' => 'datetime:H:i:s',
        'overtime_start_after' => 'datetime:H:i:s',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Company::class, 'company_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Branch::class, 'branch_id');
    }
}