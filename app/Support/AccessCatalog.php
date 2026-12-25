<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Katalog permission dan role bawaan. Sumber tunggal untuk migrasi dan seeder.
 *
 * Role bisa diubah lewat menu Role & Hak Akses. Katalog ini hanya dipakai untuk
 * membuat data awal, dan memastikan permission bawaan ada.
 */
class AccessCatalog
{
    /** @return array<string, string> kode permission => keterangan */
    public static function permissions(): array
    {
        return [
            'admin.access' => 'Masuk area admin',
            'dashboard.view' => 'Buka dashboard admin (dari menu Profil)',
            'employees.manage' => 'Kelola karyawan',
            'employees.export' => 'Export data karyawan ke Excel',
            'attendance.review' => 'Setujui atau tolak absensi',
            'attendance.logs.view' => 'Lihat log absensi',
            'attendance.logs.edit' => 'Edit log absensi',
            'attendance.logs.export' => 'Export log absensi ke Excel',
            'attendance.lock' => 'Kunci data absensi sebelum cut-off payroll',
            'settings.cutoff' => 'Atur tanggal cut-off payroll',
            'announcements.manage' => 'Kelola pengumuman di Home',
            'assessments.manage' => 'Kelola nilai assessment karyawan (input manual)',
            'submissions.review' => 'Setujui atau tolak pengajuan (pengajuan absen, dinas, izin/cuti/sakit)',
            'overtime.review' => 'Setujui atau tolak pengajuan lembur',
            'spl.view' => 'Lihat dan cetak Surat Perintah Lembur (SPL)',
            'rayacademy.view' => 'Buka menu RayAcademy di Home',
            'erp.view' => 'Buka menu ERP di Home',
            'payslip.view' => 'Kompensa: lihat slip gaji sendiri',
            'loan.view' => 'Kompensa: lihat pinjaman sendiri',
            'deduction.view' => 'Kompensa: lihat potongan rutin sendiri',
            'kalender.view' => 'Buka menu Kalender kehadiran',
            'akun.setting' => 'Buka Setting Akun: ganti password dan lupa password',
            'kontak.view' => 'Buka Direktori Kontak: lihat nama, telepon, dan email karyawan',
            'profil.edit' => 'Ajukan perubahan data pribadi dan data karyawan (perlu persetujuan HR)',
            'profil.approve' => 'Setujui atau tolak perubahan data pribadi dan data karyawan',
            'employees.sensitive' => 'Lihat dan ubah data sensitif karyawan: NIK, NPWP, rekening, dan BPJS',
            'employees.contract' => 'Lihat dan ubah akhir kontrak karyawan',
            'attendance.location_events' => 'Atur event: semua karyawan boleh absen di satu cabang pada tanggal tertentu',
            'reports.view' => 'Lihat rekap bulanan',
            'reports.export' => 'Export rekap ke Excel',
            'reports.detail' => 'Lihat detail absensi per karyawan',
            'reports.import' => 'Impor absensi dari file Excel Mekari (dengan preview)',
            'holidays.manage' => 'Kelola hari libur',
            'master.manage' => 'Kelola perusahaan, divisi, jabatan, dan jam kerja',
            'branches.manage' => 'Kelola cabang dan radius',
            'data.all_branches' => 'Lihat dan kelola data semua cabang',
            'users.manage' => 'Kelola pengguna, atur ulang akses, dan reset password',
            'users.delete' => 'Hapus akun pengguna secara permanen',
            'users.link_employee' => 'Hubungkan atau putuskan akun pengguna dengan data karyawan',
            'roles.manage' => 'kelola role dan hak akses',
            'workspace.worklog.view' => 'Jurnal Kerja: lihat daftar jurnal sendiri',
            'workspace.worklog.detail' => 'Jurnal Kerja: buka detail jurnal',
            'workspace.worklog.create' => 'Jurnal Kerja: isi jurnal baru',
            'workspace.worklog.edit' => 'Jurnal Kerja: ubah jurnal yang sudah ada',
            'workspace.worklog.delete' => 'Jurnal Kerja: hapus jurnal',
            'workspace.task.view' => 'Tugas: lihat tugas saya dan tugas yang saya berikan',
            'workspace.task.detail' => 'Tugas: buka detail tugas dan sub-tugasnya',
            'workspace.task.create' => 'Tugas: beri tugas ke bawahan',
            'workspace.task.edit' => 'Tugas: ubah status tugas yang diterima',
            'workspace.task.delete' => 'Tugas: hapus tugas yang diberikan',
            'workspace.monitor.view' => 'Admin: pantau Jurnal Kerja dan Tugas semua karyawan',
            'workspace.monitor.detail' => 'Admin: buka detail jurnal dan tugas satu karyawan',
            'workspace.organization.view' => 'Organisasi: lihat jabatan, atasan, dan bawahan sendiri',
        ];
    }

    /** @return array<string, array{label: string, permissions: list<string>}> */
    public static function roles(): array
    {
        $hr = [
            'admin.access', 'dashboard.view', 'employees.manage', 'employees.export', 'attendance.review', 'attendance.logs.view', 'attendance.logs.edit', 'attendance.logs.export', 'reports.detail',
            'submissions.review', 'overtime.review', 'reports.view', 'reports.export', 'spl.view', 'holidays.manage', 'master.manage',
            'data.all_branches', 'users.manage', 'users.link_employee', 'attendance.lock', 'attendance.location_events', 'announcements.manage', 'assessments.manage', 'settings.cutoff',
            'employees.sensitive',
        ];

        return [
            'super_admin' => [
                'label' => 'Super Admin',
                'permissions' => array_keys(self::permissions()),
            ],
            'hr' => [
                'label' => 'HR',
                'permissions' => $hr,
            ],
            'branch_admin' => [
                'label' => 'Admin Cabang',
                'permissions' => [
                    'admin.access', 'dashboard.view', 'employees.manage', 'attendance.review', 'attendance.logs.view', 'attendance.logs.export',
                    'submissions.review', 'reports.view', 'reports.export',
                ],
            ],
            'employee' => [
                'label' => 'Karyawan',
                'permissions' => [],
            ],
        ];
    }

    /** Membuat permission dan role bawaan. Aman dijalankan berulang. */
    public static function sync(): void
    {
        foreach (self::permissions() as $name => $description) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::roles() as $name => $definition) {
            $role = Role::findOrCreate($name, 'web');
            // Role bawaan hanya diisi saat pertama dibuat. Perubahan dari menu tidak ditimpa.
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($definition['permissions']);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
