<?php

/*
 * Kamus istilah Humora (UX Writing & Localization Standard V1.0).
 * Hanya mengubah label tampilan. Nilai internal database, permission key, dan route tidak berubah.
 */
return [
    // Terminologi absensi (brand)
    'work_on' => 'Work On',
    'work_off' => 'Work Off',
    'attendance' => 'Absensi',
    'actual_in' => 'Absen masuk',
    'actual_out' => 'Absen pulang',
    'scheduled_in' => 'Jam masuk',
    'scheduled_out' => 'Jam pulang',
    'working_hours' => 'Jam kerja',
    'work_duration' => 'Durasi kerja',
    'attendance_history' => 'Riwayat Absensi',
    'attendance_correction' => 'Pengajuan Absen',
    'forgot_work_on' => 'Lupa Work On',
    'forgot_work_off' => 'Lupa Work Off',

    // Label status (nilai internal database tidak diubah)
    'status' => [
        'employee' => [
            'Active' => 'Aktif',
            'Inactive' => 'Nonaktif',
            'Resigned' => 'Resign',
            'Terminated' => 'Diberhentikan',
        ],
        'approval' => [
            'auto' => 'Otomatis',
            'pending' => 'Menunggu persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            'draft' => 'Draft',
            'processing' => 'Diproses',
            'completed' => 'Selesai',
        ],
        'attendance' => [
            'present' => 'Hadir',
            'on_time' => 'Tepat waktu',
            'late' => 'Terlambat',
            'early_departure' => 'Pulang lebih awal',
            'absent' => 'Tidak Hadir',
            'leave' => 'Cuti',
            'permission' => 'Izin',
            'sick' => 'Sakit',
            'dinas' => 'Dinas',
            'incomplete' => 'Belum lengkap',
            'holiday' => 'Libur',
        ],
    ],
];
