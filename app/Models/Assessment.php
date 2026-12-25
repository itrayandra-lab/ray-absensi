<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai assessment satu karyawan. Satu karyawan boleh punya banyak assessment,
 * masing-masing dengan link sendiri (diisi manual oleh admin).
 */
class Assessment extends Model
{
    protected $fillable = [
        'employee_id', 'title', 'score', 'link', 'assessed_at', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'assessed_at' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
