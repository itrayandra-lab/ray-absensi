<?php

use App\Models\Attendance;
use Illuminate\Support\Facades\Schedule;

/*
 * Tandai absen hari ini yang sudah Work On tapi belum Work Off.
 * Dijalankan tiap malam; admin bisa memfilter "Lupa Work Off" di halaman review.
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

// Pengingat absen bolong: karyawan (H+1) dan admin (beberapa hari sebelum cut-off)
Schedule::command('attendance:remind')->dailyAt('08:00')->name('attendance-reminders');

// Push pengingat jam masuk: 5 menit sebelum dan 5 menit sesudah jam masuk
Schedule::command('attendance:shift-push')->everyMinute()->withoutOverlapping()->name('shift-push-reminders');
