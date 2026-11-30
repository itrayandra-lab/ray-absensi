<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Katalog permission dan role bawaan. Sumber tunggal untuk migrasi dan seeder.
 *
 * Role bisa diubah lewat menu Role & Permission. Katalog ini hanya dipakai untuk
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
            'attendance.review' => 'Review dan setujui absen',
            'attendance.logs.view' => 'Lihat log absensi',
            'attendance.logs.edit' => 'Edit log absensi',
            'submissions.review' => 'Setujui atau tolak pengajuan',
            'reports.view' => 'Lihat rekap bulanan',
            'reports.export' => 'Export rekap ke Excel',
            'holidays.manage' => 'Kelola hari libur',
            'master.manage' => 'Kelola perusahaan, divisi, jabatan, dan jam kerja',
            'branches.manage' => 'Kelola cabang dan radius',
            'data.all_branches' => 'Lihat dan kelola data semua cabang',
            'users.manage' => 'Kelola user, atur ulang akses, dan reset password',
            'roles.manage' => 'Kelola role dan permission',
        ];
    }

    /** @return array<string, array{label: string, permissions: list<string>}> */
    public static function roles(): array
    {
        $hr = [
            'admin.access', 'dashboard.view', 'employees.manage', 'attendance.review', 'attendance.logs.view', 'attendance.logs.edit',
            'submissions.review', 'reports.view', 'reports.export', 'holidays.manage', 'master.manage',
            'data.all_branches', 'users.manage',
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
                    'admin.access', 'dashboard.view', 'employees.manage', 'attendance.review', 'attendance.logs.view',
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
