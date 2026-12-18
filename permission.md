# Permission Ray Attendance

Dokumen ini dibaca setiap kali membuat fitur baru. Daftar permission di bawah harus sama dengan `app/Support/AccessCatalog.php`.

## Aturan wajib untuk fitur baru

1. Setiap fitur baru punya permission sendiri. Jangan pakai permission fitur lain.
2. Nama permission memakai pola `{fitur}.{aksi}` dengan aksi dari daftar di bawah.
3. Daftarkan di `AccessCatalog::permissions()` dengan keterangan dalam bahasa Indonesia.
4. Tambahkan ke role bawaan yang sesuai di `AccessCatalog::roles()`. Role yang sudah ada di database tidak ikut berubah, jadi buat migration grant untuk data yang sudah jalan.
5. Lindungi route dengan `permission:...` di `routes/web.php`.
6. Tambahkan menu di `app/Support/AppMenu.php` dan link sidebar di `resources/views/layouts/navigation.blade.php`, dengan `@can`.
7. Tulis test 403 untuk user tanpa permission, dan test 200 untuk user yang punya.
8. Perbarui tabel di file ini.

## Pola nama aksi

| Aksi | Arti | Contoh |
|------|------|--------|
| `view` | Melihat data, termasuk halaman dan cetak | `reports.view` |
| `create` | Membuat data baru | `spl.create` (belum ada) |
| `edit` | Mengubah data yang sudah ada | `attendance.logs.edit` |
| `delete` | Menghapus data | `holidays.delete` (belum ada, sekarang lewat `holidays.manage`) |
| `export` | Unduh ke Excel | `reports.export` |
| `detail` | Lihat detail satu entitas | `reports.detail` |
| `review` | Setujui atau tolak | `overtime.review` |
| `manage` | Kelola penuh (lihat, tambah, ubah, hapus) | `employees.manage` |

Permission lama yang memakai `manage` tetap dipertahankan. Fitur baru sebaiknya memecah jadi `view`, `create`, `edit`, `delete` bila perlu kontrol yang lebih rinci.

## Daftar permission saat ini

| Kode | Kategori | Keterangan |
|------|----------|------------|
| `admin.access` | Akses | Masuk area admin |
| `dashboard.view` | View | Buka dashboard admin (dari menu Profil) |
| `employees.manage` | Manage | Kelola karyawan |
| `employees.export` | Export | Export data karyawan ke Excel |
| `attendance.review` | Review | Setujui atau tolak absensi |
| `attendance.logs.view` | View | Lihat log absensi |
| `attendance.logs.edit` | Edit | Edit log absensi |
| `attendance.logs.export` | Export | Export log absensi ke Excel |
| `attendance.lock` | Manage | Kunci data absensi sebelum cut-off payroll |
| `settings.cutoff` | Edit | Atur tanggal cut-off payroll |
| `announcements.manage` | Manage | Kelola pengumuman di Home |
| `submissions.review` | Review | Setujui atau tolak pengajuan (absen, dinas, izin/cuti/sakit) |
| `overtime.review` | Review | Setujui atau tolak pengajuan lembur |
| `spl.view` | View | Lihat dan cetak Surat Perintah Lembur (SPL) |
| `attendance.location_events` | Manage | Atur event: semua karyawan boleh absen di satu cabang pada tanggal tertentu |
| `reports.view` | View | Lihat rekap bulanan |
| `reports.export` | Export | Export rekap ke Excel |
| `reports.detail` | Detail | Lihat detail absensi per karyawan |
| `holidays.manage` | Manage | Kelola hari libur |
| `master.manage` | Manage | Kelola perusahaan, divisi, jabatan, dan jam kerja |
| `branches.manage` | Manage | Kelola cabang dan radius |
| `data.all_branches` | Akses | Lihat dan kelola data semua cabang |
| `users.manage` | Manage | Kelola pengguna, atur ulang akses, dan reset password |
| `users.delete` | Delete | Hapus akun pengguna secara permanen |
| `users.link_employee` | Edit | Hubungkan atau putuskan akun pengguna dengan data karyawan |
| `roles.manage` | Manage | Kelola role dan hak akses |

## Role bawaan

| Role | Isi |
|------|-----|
| `super_admin` | Semua permission di atas |
| `hr` | Semua kecuali `branches.manage` dan `roles.manage`. Termasuk `spl.view`, `reports.detail`, `employees.export`, `settings.cutoff` |
| `branch_admin` | `admin.access`, `dashboard.view`, `employees.manage`, `attendance.review`, `attendance.logs.view`, `attendance.logs.export`, `submissions.review`, `reports.view`, `reports.export` |
| `employee` | Tidak ada permission admin |

## Catatan SPL

- SPL terbit otomatis saat pengajuan lembur disetujui, dengan nomor `NN/SPL/{bulan romawi}/{YYYY}`, misalnya `01/SPL/XII/2026`. NN adalah nomor urut 2 digit yang reset tiap bulan.
- Yang bisa menyetujui lembur adalah user dengan `overtime.review`. Yang bisa melihat dan mencetak SPL adalah user dengan `spl.view`.
- Belum diputuskan: apakah penerbitan SPL perlu permission `spl.create` terpisah dari `overtime.review`.
