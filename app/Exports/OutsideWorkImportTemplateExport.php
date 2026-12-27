<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/**
 * Template impor Dinas/Izin-Cuti/Lembur (Bahasa Indonesia) — kolom bertanda * wajib diisi.
 * Jenis berupa dropdown (data validation) berisi: Dinas, Cuti, Izin, Sakit, atau Lembur,
 * supaya tidak salah ketik. Tanggal YYYY-MM-DD, jam HH:MM.
 * Header Inggris (Type, Start Date, Destination, Start Time, End Time, Reason) juga diterima saat import.
 */
class OutsideWorkImportTemplateExport implements FromArray, WithColumnWidths, WithEvents, WithHeadings, WithTitle
{
    public const JENIS = ['Dinas', 'Cuti', 'Izin', 'Sakit', 'Lembur'];

    /** Dropdown pada kolom Jenis (C) untuk baris input di bawah contoh. */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $validation = $event->sheet->getDelegate()->getCell('C2')->getDataValidation();
                $validation->setType(DataValidation::TYPE_LIST);
                $validation->setFormula1('"'.implode(',', self::JENIS).'"');
                $validation->setShowDropDown(false);
                $validation->setAllowBlank(true);
                $validation->setPromptTitle('Jenis');
                $validation->setPrompt('Pilih salah satu: '.implode(', ', self::JENIS));
                $validation->setShowInputMessage(true);
                $validation->setSqref('C2:C1000');
                $event->sheet->getDelegate()->setDataValidation('C2:C1000', $validation);
            },
        ];
    }
    public function headings(): array
    {
        return ['ID Karyawan*', 'Nama Lengkap', 'Jenis*', 'Tanggal Mulai*', 'Tanggal Selesai', 'Tujuan', 'Jam Mulai', 'Jam Selesai', 'Alasan'];
    }

    public function columnWidths(): array
    {
        return ['A' => 14, 'B' => 22, 'C' => 12, 'D' => 15, 'E' => 15, 'F' => 18, 'G' => 12, 'H' => 12, 'I' => 24];
    }

    public function array(): array
    {
        return [
            ['1803', 'Contoh Karyawan', 'Dinas', '2026-12-27', '2026-12-28', 'Bandung', '', '', 'Kunjungan klien'],
            ['1803', 'Contoh Karyawan', 'Cuti', '2026-12-29', '2026-12-30', '', '', '', 'Liburan keluarga'],
            ['1803', 'Contoh Karyawan', 'Lembur', '2026-12-30', '2026-12-30', '', '17:00', '20:00', 'Selesai pekerjaan'],
        ];
    }

    public function title(): string
    {
        return 'Import Diluar Jam Kerja';
    }
}
