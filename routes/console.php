<?php

use App\Models\Attendance;
use Illuminate\Support\Facades\Schedule;

/*
 * Tandai absen hari ini yang sudah check-in tapi belum check-out.
 * Dijalankan tiap malam; admin bisa memfilter "Lupa check-out" di halaman review.
 */
Schedule::call(function () {
    Attendance::whereDate('work_date', now()->toDateString())
        ->whereNotNull('check_in_at')
        ->whereNull('check_out_at')
        ->update([
            'flag_missing_checkout' => true,
            'approval_status' => Attendance::APPROVAL_PENDING,
        ]);
})->dailyAt('23:55')->name('mark-missing-checkout');
