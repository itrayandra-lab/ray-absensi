<?php

namespace App\Support;

use App\Models\User;

/**
 * Daftar menu aplikasi. Dipakai Home (menu aksi) dan Dashboard (menu + ringkasan).
 * Setiap item hanya muncul jika user punya permission yang diminta (atau tidak perlu permission).
 */
class AppMenu
{
    /**
     * @return array<string, list<array{route: string, icon: string, color: string, title: string, desc: string}>>
     */
    public static function groups(User $user): array
    {
        $groups = [];

        if ($user->employee) {
            $groups['Karyawan'] = array_values(array_filter([
                self::item('absen.show', 'clock', 'indigo', 'Absensi', 'Work On / Work Off dengan GPS dan selfie'),
                self::item('riwayat.index', 'calendar', 'emerald', 'Riwayat Absensi', 'Rekap absen per bulan'),
                self::item('pengajuan.index', 'clipboard', 'amber', 'Pengajuan Saya', 'Pengajuan absen, dinas luar kota, izin, cuti, atau sakit'),
            ]));
        }

        if ($user->isAdmin()) {
            $groups['Absensi'] = self::allowed($user, [
                ['admin.pengajuan.index', 'submissions.review|overtime.review', 'clipboard', 'amber', 'Persetujuan Pengajuan', 'Pengajuan absen, dinas, izin/cuti/sakit, dan lembur'],
                ['admin.attendances.index', 'attendance.review', 'clipboard', 'amber', 'Persetujuan Absensi', 'Persetujuan absen yang perlu dicek dan lupa Work Off'],
                ['admin.logs.index', 'attendance.logs.view', 'clock', 'indigo', 'Log Absensi', 'Catatan absen semua karyawan, jam masuk dan pulang'],
                ['admin.locks.index', 'attendance.lock', 'lock', 'rose', 'Kunci Absensi', 'Kunci data sebelum cut-off payroll'],
                ['admin.reports.index', 'reports.view', 'chart', 'emerald', 'Rekap Bulanan', 'Rekap per karyawan dan export Excel'],
            ]);

            $groups['Data & Pengaturan'] = self::allowed($user, [
                ['admin.employees.index', 'employees.manage', 'users', 'sky', 'Karyawan', 'Data karyawan, cabang absen, dan jam kerja'],
                ['admin.companies.index', 'master.manage', 'building', 'violet', 'Perusahaan', 'Daftar perusahaan'],
                ['admin.divisions.index', 'master.manage', 'users', 'sky', 'Divisi', 'Contoh: Produksi, Marketing, Keuangan'],
                ['admin.holidays.index', 'holidays.manage', 'calendar', 'teal', 'Hari Libur', 'Libur nasional dan libur khusus cabang'],
                ['admin.announcements.index', 'announcements.manage', 'clipboard', 'amber', 'Pengumuman', 'Tampil di Home semua karyawan'],
                ['admin.branches.index', 'branches.manage', 'pin', 'violet', 'Cabang & Radius', 'Titik lokasi dan radius absen di peta'],
                ['admin.location-events.index', 'attendance.location_events', 'pin', 'rose', 'Event', 'Semua karyawan boleh absen di satu cabang pada tanggal tertentu'],
                ['admin.positions.index', 'master.manage', 'briefcase', 'rose', 'Jabatan', 'Contoh: Staf, Supervisor, Manajer'],
                ['admin.work-schedules.index', 'master.manage', 'calendar', 'teal', 'Pengaturan Jam Kerja', 'Contoh: Pabrik Sen–Jum 08–17'],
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
