<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan aplikasi key-value. Nilai kosong memakai default dari config/attendance.php. */
class AppSetting extends Model
{
    public const CUTOFF_DAY = 'cutoff_day';

    protected $fillable = ['key', 'value'];

    /** Tanggal cut-off payroll (1–28). 28 adalah batas agar aman di bulan pendek. */
    public static function cutoffDay(): int
    {
        $value = static::where('key', self::CUTOFF_DAY)->value('value');

        return $value !== null ? (int) $value : (int) config('attendance.cutoff_day');
    }

    public static function setCutoffDay(int $day): void
    {
        static::updateOrCreate(['key' => self::CUTOFF_DAY], ['value' => (string) $day]);
    }
}
