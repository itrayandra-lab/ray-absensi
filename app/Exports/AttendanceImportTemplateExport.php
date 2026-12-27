<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Template impor absensi berbahasa Indonesia (15 kolom) — kolom bertanda * wajib diisi.
 * Tanggal format YYYY-MM-DD, semua jam format HH:MM (24 jam), sesuai validasi per baris di AttendanceImportService.
 * Header Inggris (export Mekari/Talenta) tetap diterima saat import.
 */
class AttendanceImportTemplateExport implements FromArray, WithColumnWidths, WithHeadings, WithTitle
{
    public function headings(): array
    {
        return [
            'ID Karyawan*', 'Nama Lengkap', 'Tanggal*', 'Shift', 'Kode Shift', 'Label Shift', 'Jadwal Masuk', 'Jadwal Pulang',
            'Kode Kehadiran', 'Jam Masuk', 'Jam Pulang', 'Jam Mulai Lembur', 'Jam Selesai Lembur', 'Lembur Sebelum Jadwal', 'Lembur Sesudah Jadwal',
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 14, 'B' => 22, 'C' => 13, 'D' => 16, 'E' => 12, 'F' => 13, 'G' => 14, 'H' => 14, 'I' => 15, 'J' => 12, 'K' => 12, 'L' => 18, 'M' => 19, 'N' => 20, 'O' => 21];
    }

    public function array(): array
    {
        return [
            // Contoh baris hadir dengan lembur
            ['1803', 'Contoh Karyawan', '2026-12-01', 'Shift Kantor', 'KTR', 'Kantor', '08:00', '17:00', 'H', '08:00', '17:00', '17:00', '20:00', '0', '3'],
            // Contoh baris cuti: tanpa Check In -> dilewati saat impor
            ['1803', 'Contoh Karyawan', '2026-12-02', 'Shift Kantor', 'KTR', 'Kantor', '08:00', '17:00', 'CT', '', '', '', '', '', ''],
        ];
    }

    public function title(): string
    {
        return 'Import Absensi';
    }
}
