<?php

return [
    // Pengajuan (koreksi, dinas, cuti) boleh untuk tanggal mulai dari sebulan lalu sampai hari ini.
    // Periode gaji 26–25: pengajuan untuk periode yang sudah ditutup tanggal 25 tetap bisa diajukan sampai batas ini.
    'submission_back_months' => (int) env('ATTENDANCE_SUBMISSION_BACK_MONTHS', 1),
];
