<?php

namespace App\Support;

use App\Models\User;

/**
 * Daftar menu aplikasi. Dipakai Home (menu aksi) dan Dashboard (menu + ringkasan).
 * Setiap item hanya muncul jika user punya permission yang diminta (atau tidak perlu permission).
 */
class AppMenu
{
    public const RAYACADEMY_URL = 'https://rayacademy.id/auth/sso/callback';
    public const ERP_URL = 'https://erp.lunaray.id/portal/auth/sso/redirect';

    /**
     * @return array<string, list<array{route: string, icon: string, color: string, title: string, desc: string}>>
     */
    public static function groups(User $user): array
    {
        $groups = [];

        if ($user->employee) {
            $groups['Karyawan'] = array_merge(
                [
                    self::item('absen.show', 'clock', 'indigo', 'Absensi', 'Work On / Work Off dengan GPS dan selfie'),
                    self::item('riwayat.index', 'calendar', 'emerald', 'Riwayat Absensi', 'Rekap absen per periode'),
                    self::item('muslim.index', 'mosque', 'emerald', 'Muslim Daily', 'Al-Qur\'an, doa harian, murottal, dan jadwal shalat'),
                ],
                // Link eksternal: kolom "route" berisi URL lengkap (lihat menu-grid)
                self::allowed($user, [
                    ['kalender.index', 'kalender.view', 'calendar', 'teal', 'Kalender', 'Kehadiran per hari dalam satu bulan'],
                    [self::RAYACADEMY_URL, 'rayacademy.view', 'brand/icon-rayacademy.png', 'emerald', 'RayAcademy', 'Buka RayAcademy'],
                    ['workspace.worklog', 'workspace.worklog.view', 'clipboard', 'indigo', 'Jurnal Kerja', 'Aktivitas, hasil, dan kendala harian'],
                    ['workspace.tasks', 'workspace.task.view', 'inbox', 'amber', 'Tugas', 'Tugas saya dan tugas untuk bawahan'],
                    ['workspace.organization', 'workspace.organization.view', 'briefcase', 'violet', 'Organisasi', 'Jabatan, atasan, dan bawahan saya'],
                    [self::ERP_URL, 'erp.view', 'brand/favicon-lunaray.png', 'indigo', 'ERP', 'Buka ERP Lunaray'],
                ]),
                [self::item('pengajuan.index', 'clipboard', 'amber', 'Pengajuan Saya', 'Pengajuan absen, dinas luar kota, izin, cuti, atau sakit')],
                // Nilai Assessment karyawan hanya di grid Aplikasi Home (feature-grid), tidak di sidebar/menu-grid.
            );
        }

        if ($user->isAdmin()) {
            $groups['Absensi'] = self::allowed($user, [
                ['admin.pengajuan.index', 'submissions.review|overtime.review', 'clipboard', 'amber', 'Persetujuan Pengajuan', 'Pengajuan absen, dinas, izin/cuti/sakit, dan lembur'],
                ['admin.attendances.index', 'attendance.review', 'clipboard', 'amber', 'Persetujuan Absensi', 'Persetujuan absen yang perlu dicek dan lupa Work Off'],
                ['admin.spl.index', 'spl.view', 'clipboard', 'emerald', 'Surat Perintah Lembur', 'SPL lembur yang sudah terbit, siap dicetak'],
                ['admin.logs.index', 'attendance.logs.view', 'clock', 'indigo', 'Log Absensi', 'Catatan absen semua karyawan, jam masuk dan pulang'],
                ['admin.locks.index', 'attendance.lock', 'lock', 'rose', 'Kunci Absensi', 'Kunci data sebelum cut-off payroll'],
                ['admin.reports.index', 'reports.view', 'chart', 'emerald', 'Rekap Bulanan', 'Rekap per karyawan dan export Excel'],
                ['admin.reports.outside', 'reports.view', 'calendar', 'sky', 'Rekap Diluar Jam Kerja', 'Rekap dinas, izin/cuti/sakit, dan lembur per karyawan'],
            ]);

            $groups['Pantau Ruang Kerja'] = self::allowed($user, [
                ['admin.workspace.worklogs', 'workspace.monitor.view', 'clipboard', 'indigo', 'Pantau Jurnal Kerja', 'Jurnal semua karyawan dan yang belum mengisi'],
                ['admin.workspace.tasks', 'workspace.monitor.view', 'inbox', 'amber', 'Pantau Tugas', 'Tugas semua karyawan beserta status dan tenggat'],
                ['admin.workspace.organization', 'workspace.organization.view', 'building', 'violet', 'Bagan Organisasi', 'Jabatan, atasan, dan pemegang jabatan'],
            ]);

            $groups['Data & Pengaturan'] = self::allowed($user, [
                ['admin.employees.index', 'employees.manage', 'users', 'sky', 'Karyawan', 'Data karyawan, cabang absen, dan jam kerja'],
                ['admin.profile-changes.index', 'profil.approve', 'user', 'amber', 'Perubahan Data Profil', 'Setujui perubahan data pribadi dan karyawan yang diajukan user'],
                ['admin.companies.index', 'master.manage', 'building', 'violet', 'Perusahaan', 'Daftar perusahaan'],
                ['admin.divisions.index', 'master.manage', 'users', 'sky', 'Divisi', 'Contoh: Produksi, Marketing, Keuangan'],
                ['admin.holidays.index', 'holidays.manage', 'calendar', 'teal', 'Hari Libur', 'Libur nasional dan libur khusus cabang'],
                ['admin.announcements.index', 'announcements.manage', 'clipboard', 'amber', 'Pengumuman', 'Tampil di Home semua karyawan'],
                ['admin.assessments.index', 'assessments.manage', 'chart', 'violet', 'Nilai Assessment', 'Input manual nilai dan link assessment per karyawan'],
                ['admin.branches.index', 'branches.manage', 'pin', 'violet', 'Cabang & Radius', 'Titik lokasi dan radius absen di peta'],
                ['admin.location-events.index', 'attendance.location_events', 'pin', 'rose', 'Event', 'Semua karyawan boleh absen di satu cabang pada tanggal tertentu'],
                ['admin.positions.index', 'master.manage', 'briefcase', 'rose', 'Jabatan', 'Contoh: Staf, Supervisor, Manajer'],
                ['admin.work-schedules.index', 'master.manage', 'calendar', 'teal', 'Pengaturan Jam Kerja', 'Contoh: Pabrik Sen–Jum 08–17'],
                ['admin.settings.cutoff.index', 'settings.cutoff', 'calendar', 'rose', 'Cut-off Payroll', 'Tanggal batas periode absensi dan kunci'],
            ]);

            $groups['Akses'] = self::allowed($user, [
                ['admin.users.index', 'users.manage', 'users', 'sky', 'Pengguna & Akses', 'Atur role, cabang, dan reset password user'],
                ['admin.roles.index', 'roles.manage', 'briefcase', 'rose', 'Role & Hak Akses', 'Tentukan hak akses tiap role'],
            ]);
        }

        // Buang grup yang kosong
        return array_filter($groups, fn ($items) => $items !== []);
    }

    /** @return array{route: string, icon: string, color: string, title: string, desc: string} */
    private static function item(string $route, string $icon, string $color, string $title, string $desc): array
    {
        return compact('route', 'icon', 'color', 'title', 'desc');
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}>  $defs
     * @return list<array{route: string, icon: string, color: string, title: string, desc: string}>
     */
    private static function allowed(User $user, array $defs): array
    {
        $items = [];
        foreach ($defs as [$route, $permission, $icon, $color, $title, $desc]) {
            // "a|b" berarti cukup punya salah satu permission
            if (collect(explode('|', $permission))->contains(fn (string $p) => $user->can($p))) {
                $items[] = self::item($route, $icon, $color, $title, $desc);
            }
        }

        return $items;
    }
}
