<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu verifikasi berhasil nomor WhatsApp karyawan lewat OTP (sekali sebulan). */
class WhatsappVerification extends Model
{
    protected $fillable = ['user_id', 'employee_id', 'phone', 'verified_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
