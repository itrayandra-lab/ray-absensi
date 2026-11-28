<?php

return [
    // Batas pengajuan koreksi absen ke belakang (hari)
    'correction_max_days' => (int) env('ATTENDANCE_CORRECTION_MAX_DAYS', 7),
];
