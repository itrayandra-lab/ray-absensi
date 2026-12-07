<?php

return [
    // Pengajuan (koreksi, dinas, cuti) boleh untuk tanggal mulai dari sebulan lalu sampai hari ini.
    // Periode gaji 26–25: pengajuan untuk periode yang sudah ditutup tanggal 25 tetap bisa diajukan sampai batas ini.
    'submission_back_months' => (int) env('ATTENDANCE_SUBMISSION_BACK_MONTHS', 1),

    // Tanggal cut-off payroll. Admin diingatkan mulai beberapa hari sebelumnya jika masih ada absen bolong.
    'cutoff_day' => (int) env('ATTENDANCE_CUTOFF_DAY', 25),
    'cutoff_reminder_days' => (int) env('ATTENDANCE_CUTOFF_REMINDER_DAYS', 3),

    // Saldo cuti tahunan (hari kerja kalender per tahun). Sakit dan izin tidak mengurangi saldo.
    'leave_quota_days' => (int) env('ATTENDANCE_LEAVE_QUOTA_DAYS', 12),
];
