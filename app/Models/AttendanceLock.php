<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Kunci absensi: setelah dikunci sampai tanggal tertentu (biasanya cut-off payroll 25),
 * data absen pada tanggal tersebut tidak bisa diubah lagi.
 *
 * Kunci hanya bisa diperpanjang ke depan. Pengajuan yang sudah masuk sebelum kunci terakhir dibuat
 * tetap boleh diputuskan, karena itu adalah proses approval yang sudah berjalan.
 */
class AttendanceLock extends Model
{
    protected $fillable = ['locked_through', 'locked_by'];

    protected function casts(): array
    {
        return ['locked_through' => 'date'];
    }

    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public static function latest(): ?self
    {
        return static::orderByDesc('locked_through')->orderByDesc('id')->first();
    }

    /**
     * Apakah perubahan pada tanggal ini diblokir.
     * Jika $submittedAt diisi dan pengajuan dibuat sebelum kunci terakhir, perubahan tetap diizinkan.
     */
    public static function blocks(Carbon $date, ?Carbon $submittedAt = null): bool
    {
        $lock = static::latest();
        if (! $lock || $date->toDateString() > $lock->locked_through->toDateString()) {
            return false;
        }

        return ! ($submittedAt && $submittedAt->lt($lock->created_at));
    }

    /** @throws ValidationException */
    public static function ensureOpen(Carbon $date, string $key = 'attendance'): void
    {
        if (static::blocks($date)) {
            throw ValidationException::withMessages([$key => 'Data absensi periode ini sudah dikunci.']);
        }
    }
}
