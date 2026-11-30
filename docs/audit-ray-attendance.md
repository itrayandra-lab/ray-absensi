# Audit Ray-Attendance (Humora)

Ruang lingkup: UI/UX, fitur, frontend, backend, keamanan, efektivitas, bug, dan kesalahan logika.

Metode:
- Membaca kode: route, controller, service, model, migrasi, view, dan konfigurasi.
- Menjalankan test suite: **72 test lulus (226 assertion)** sebelum perbaikan. Setelah perbaikan: **95 test lulus (287 assertion)**.
- Verifikasi langsung dengan test sementara untuk 4 dugaan bug. Hasilnya sudah dikonfirmasi, dan file test sementara sudah dihapus.

Catatan: test suite yang ada tidak mencakup keempat bug di bagian 1. Ini sebabnya bug tersebut lolos.

---

## 1. Bug dan kesalahan logika (terkonfirmasi)

### 1.1 Approve koreksi absen gagal (500) untuk karyawan dengan cabang dari perusahaan — **Tinggi (sudah diperbaiki)**

- Lokasi: `app/Services/SubmissionService.php`, `approveCorrection()`:
  `$attendance->branch_id = $attendance->branch_id ?: $employee->branch_id;`
- Penyebab: sejak cabang diturunkan dari perusahaan, `employees.branch_id` sering `null`. Kolom `attendances.branch_id` tetap `NOT NULL`.
- Verifikasi: `SQLSTATE[23000] NOT NULL constraint failed: attendances.branch_id`.
- Dampak: HR tidak bisa menyetujui koreksi absen untuk hari yang belum punya record absen.
- Perbaikan: pakai `$employee->homeBranch()?->id`. Jika tetap `null`, tolak dengan pesan yang jelas, jangan biarkan error database.

### 1.2 Keputusan pengajuan bisa diubah berkali-kali — **Sedang-Tinggi (sudah diperbaiki)**

- Lokasi: `SubmissionService::decide()` dan `SubmissionReviewController::decide()`. Tidak ada pengecekan status `pending`.
- Verifikasi: koreksi di-approve lalu di-reject. Status akhirnya `rejected`, tetapi record absen yang sudah dibuat dari approve tetap ada.
- Dampak: absensi bisa berubah diam-diam, dan jejak keputusan hilang. Dua admin bisa saling menimpa.
- Perbaikan: hanya proses jika `status = pending`. Bungkus dalam transaksi dengan `lockForUpdate()`.

### 1.3 Foto tersimpan walau check-in ditolak — **Sedang**

- Lokasi: `AttendanceController::checkIn()` memanggil `storePhoto()` sebelum `AttendanceService::checkIn()`, yang bisa melempar error "sudah check-in".
- Verifikasi: dua kali check-in, file yang tersimpan 2 (seharusnya 1).
- Dampak: file yatim menumpuk di storage. Ini juga memperbesar masalah privasi di bagian 2.1.
- Perbaikan: validasi bisnis dulu, atau hapus file bila transaksi gagal.

### 1.4 Admin cabang bisa membuat karyawan di luar cabangnya — **Tinggi (sudah diperbaiki)**

- Lokasi: `Admin/EmployeeController::store()` tidak memeriksa cakupan cabang. `update()` hanya memeriksa karyawan lama, lalu mengizinkan `company_id` diganti ke perusahaan lain.
- Verifikasi: admin cabang A berhasil membuat karyawan di PT B (HTTP 302, data tersimpan).
- Dampak: pelanggaran batas akses antar cabang. Karyawan juga bisa "keluar" dari cakupan admin cabang setelah diedit.
- Perbaikan: validasi `company_id` harus berada dalam cakupan cabang admin, pada `store` dan `update`.

### 1.5 Log absen super admin bisa menghasilkan data tidak konsisten — **Rendah-Sedang**

- Lokasi: `Admin/AttendanceLogController::update()`.
- Masalah: `check_in_at` boleh dikosongkan sementara `check_out_at` diisi. Tidak ada pengecekan bahwa check-out membutuhkan check-in. `status` juga tidak dihitung ulang dari jam masuk baru.
- Perbaikan: validasi bahwa check-out hanya ada jika check-in ada. Hitung ulang status atau minta super admin memilih status dengan sadar.

### 1.6 Method tidak terpakai: `SubmissionService::onLeave()` dan `onTrip()` — **Rendah**

- Dua method ini tidak dipanggil di mana pun. Logikanya sudah ada di `AttendanceHistoryController` dan `RecapService`. Hapus, atau pakai di satu tempat supaya logika tidak terduplikasi.

---

## 2. Keamanan

### 2.1 Foto selfie dan lampiran dokumen bisa diakses tanpa login — **Tinggi**

- Penyebab: file disimpan di disk `public` (`storage/app/public`, lewat symlink `public/storage`). Foto dan lampiran diakses langsung dengan `asset('storage/...')`, tanpa pengecekan login atau role.
- Dampak: foto selfie karyawan dan **surat dokter** (data kesehatan) bisa diakses siapa pun yang punya URL. Nama file acak mengurangi risiko tebakan, tetapi tidak menggantikan kontrol akses.
- Perbaikan: simpan di disk `local` (private). Sajikan lewat controller yang memeriksa role dan cakupan cabang. Gunakan `response()->file()` atau `Storage::disk('local')->response()`.

### 2.2 Verifikasi lokasi dan foto hanya di sisi klien — **Risiko desain (Sedang)**

- GPS dikirim dari browser. Server hanya menghitung jarak dari koordinat itu. Mock location bisa dipakai.
- Foto dari kamera tidak diverifikasi. Tidak ada deteksi "wajah hidup" (liveness) atau cek lokasi/waktu di foto.
- Mitigasi yang sudah ada: absen di luar radius ditandai dan masuk review HR. Ini sudah cukup baik untuk skala kecil, tetapi tidak mencegah kecurangan yang disengaja.
- Saran: catat `accuracy` GPS dari browser, batasi jarak lompat yang tidak wajar antar absen, dan dokumentasikan risiko ini ke HR.

### 2.3 Konfigurasi `APP_DEBUG=true` — **Tinggi jika dipakai di produksi**

- `.env` yang ada: `APP_ENV=local`, `APP_DEBUG=true`. Ini aman di mesin lokal.
- `.htaccess` menyebut "shared hosting". Jika file `.env` yang sama dipakai di hosting, halaman error akan menampilkan stack trace dan variabel konfigurasi.
- Perbaikan: di produksi pakai `APP_ENV=production` dan `APP_DEBUG=false`. Pastikan `.env` tidak ikut ter-upload dari repo lokal.

### 2.4 Akses menu admin dan batasan role — **Sudah baik, dengan catatan**

- Route admin dibungkus `role:super_admin,branch_admin`. Route master, log edit, dan cabang dibatasi super admin. Ini sudah benar.
- Catatan: pola `branchScope()` harus dipastikan di setiap create/update/delete. Temuan 1.4 menunjukkan pola ini belum konsisten.

### 2.5 Login dan rate limit — **Baik**

- Login dibatasi 5 percobaan (`LoginRequest`), lalu dikunci sementara. Reset password dibatasi `throttle:6,1`. Ini sudah cukup.
- Absen (`check-in`/`check-out`) tidak diberi throttle. Dampaknya kecil karena ada batas satu absen per hari.

### 2.6 Hapus akun super admin tanpa pengaman — **Rendah**

- `ProfileController::destroy()` tidak mencegah super admin satu-satunya menghapus akunnya sendiri. Sistem bisa kehilangan admin.
- Perbaikan: larang hapus jika tidak ada super admin lain.

---

## 3. Efektivitas dan performa

### 3.1 N+1 query di rekap bulanan — **Sedang**

- Lokasi: `RecapService::monthlyRecap()`. Di dalam loop per karyawan, per hari, dan per libur, ada pemanggilan `$employee->homeBranch()` dan `allowedBranches()`. Setiap pemanggilan menjalankan beberapa query.
- Filter cabang juga memanggil `allowedBranches()` untuk setiap karyawan.
- Dampak: waktu muat meningkat tajam saat jumlah karyawan naik. Belum diukur, tetapi polanya jelas dari kode.
- Perbaikan: muat cabang dan hari libur sekali di awal, simpan di array, lalu hitung dari memori.

### 3.2 Penyimpanan file yatim — **Sedang** (lihat 1.3)

### 3.3 Query dashboard dan review belum diperiksa satu per satu

- Dashboard dan halaman review menjalankan beberapa query hitung. Belum diaudit detail dalam audit ini. Disarankan pakai `EXPLAIN` bila data membesar.

### 3.4 Impor Excel

- `ExcelImportService` memakai transaksi dengan mode `commit`/`rollback`, sehingga impor bisa dijalankan sebagai uji coba. Ini baik.
- Belum diaudit detail untuk validasi baris dan penanganan duplikat.

---

## 4. Frontend dan UI/UX

### 4.0 Halaman awal sama untuk semua role — **Sedang (sudah diperbaiki)**

- Sebelumnya, karyawan dan super admin sama-sama diarahkan ke `/dashboard` setelah login. Dashboard berisi menu admin, sehingga pengalaman karyawan dan admin bercampur.
- Perbaikan: `User::homeRoute()`. Admin ke `/dashboard`. Karyawan yang sudah siap absen ke `/absen`. Berlaku untuk login, daftar akun, verifikasi email, konfirmasi password, dan `/`. Menu bawah dan tombol Beranda ikut menyesuaikan.
- Catatan: karyawan yang belum siap absen (belum ada jam kerja atau cabang) tetap ke dashboard, supaya tidak terjadi perulangan redirect dengan halaman absen.
- Test: `tests/Feature/HomeRouteTest.php`.

### 4.1 Campuran bahasa Indonesia dan Inggris — **Sedang**

- Label di halaman profil: "Name", "Email", "Current Password", "New Password", "Confirm Password".
- Modal hapus akun memakai teks Inggris default Laravel.
- Menu bawah memakai "Home", "Attendance", "Request", "Profile", sementara isi halaman berbahasa Indonesia.
- Penyebab: `APP_LOCALE` sudah `id`, tetapi folder `lang/` tidak ada di repo. Pesan default Laravel (termasuk `auth.failed`: "These credentials do not match our records") tampil dalam bahasa Inggris.
- Perbaikan: tambahkan `lang/id/` (validasi, auth, pagination, passwords) dan seragamkan label menu.

### 4.2 Teks registrasi menyesatkan — **Sedang**

- Halaman daftar akun menulis "buat email dan password". Kode membuat akun tanpa email dan login memakai ID karyawan.

### 4.3 Halaman keamanan memuat hapus akun — **Rendah**

- Tombol hapus akun ada di halaman yang sama dengan ganti password. Ada modal konfirmasi dan verifikasi password, jadi risiko kecil. Pertimbangkan untuk memisahkannya ke bagian paling bawah dengan label peringatan yang lebih jelas.

### 4.4 Halaman absen — **Baik**

- Jam real-time, status GPS berwarna, pratinjau selfie, dan pesan hasil sudah jelas.
- Kamera diminta langsung dan tidak bisa dari galeri, sesuai kebijakan. Ini bagus untuk mencegah foto lama dipakai.
- Catatan: tombol check-in dan check-out tidak memberi tahu alasan kenapa tidak aktif (misalnya "belum check-in"). Tambahkan teks bantuan di bawahnya.

### 4.5 Form pengajuan — **Baik, dengan catatan**

- Field kondisional (jam masuk/pulang mengikuti jenis koreksi) sudah diatur. Ini praktis.
- Tanggal belum diberi batas `min` di input, sehingga validasi baru terlihat setelah kirim. Tambahkan `min`/`max` sesuai aturan server.
- Lihat juga `docs/analisis-form-input.md` untuk daftar kolom wajib.

### 4.6 Aksesibilitas — **Perlu diperiksa**

- Belum diuji dengan pembaca layar. Periksa kontras teks abu-abu kecil (`text-slate-500`, `text-xs`) dan ukuran target sentuh tombol navigasi bawah.

---

## 5. Kualitas kode dan pengujian

- **Arsitektur baik:** logika absen, rekap, dan persetujuan dipisah ke service. Model punya scope dan helper yang jelas.
- **Test suite:** 95 test lulus. Test untuk 1.1, 1.2, dan 1.4 sudah ditambahkan di `tests/Feature/AccessControlTest.php`. Belum ada test untuk foto yatim (1.3).
- **Kode mati:** `EmployeeController::formData()` punya variabel `$scope` yang tidak dipakai. `store()` punya variabel transaksi `$employee` yang tidak dipakai, dan ada baris kosong berlebihan. Rapikan.
- **Konsistensi:** pola cakupan cabang (`branchScope()`) dipakai di banyak tempat, tetapi tidak di semua aksi tulis. Tambahkan helper tunggal untuk validasi "boleh menulis data ini".

---

## 6. Urutan perbaikan yang disarankan

1. **Segera:** 1.1 (approve koreksi gagal), 1.4 (batas cabang saat buat karyawan), 2.1 (foto dan surat dokter publik).
2. **Minggu ini:** 1.2 (keputusan ganda), 1.3 (foto yatim), 2.3 (konfigurasi produksi).
3. **Berikutnya:** 3.1 (N+1 rekap), 4.1 (lokalisasi `lang/id`), 1.5 (konsistensi log edit).
4. **Tambahkan test** untuk setiap bug di atas agar tidak kembali.

---

## 7. Akses berbasis role dan permission (perbaikan terbaru)

Masalah yang diangkat: role hanya tiga yang tetap, tidak ada cara mengatur ulang akses user yang lupa aksesnya, dan persetujuan hanya bisa satu per satu.

Yang sudah dikerjakan:
- **Spatie laravel-permission** dipasang (`^8.5`). Permission dan role bawaan ada di `app/Support/AccessCatalog.php`. Role bawaan: `super_admin`, `hr`, `branch_admin`, `employee`.
- **Pengecekan akses** sekarang memakai permission (`can()`), bukan nama role. Route admin dibatasi lewat middleware `permission:...`. Middleware `EnsureRole` lama sudah dihapus.
- **Cakupan cabang** ditentukan oleh permission `data.all_branches`, bukan nama role. HR bisa melihat semua cabang tanpa menjadi super admin.
- **Menu Pengguna & Akses** (`admin/users`): ubah role, cabang, dan reset password user yang lupa akses. User tidak bisa mengubah role sendiri. Hanya super admin yang bisa mengubah atau memberi role super admin.
- **Menu Role & Permission** (`admin/roles`): buat role baru dan atur permission-nya. Role super admin dikunci.
- **Persetujuan massal** untuk pengajuan dan review absensi: centang beberapa baris, lalu setujui atau tolak sekaligus. Yang sudah diputuskan atau di luar cabang dilewati dan dilaporkan.
- Bug 1.1, 1.2, dan 1.4 ikut diperbaiki, lihat bagian 1.

Catatan:
- Kolom `users.role` masih ada sebagai cerminan untuk data lama. Pengecekan akses tidak lagi memakai kolom ini.
- Test: 95 lulus, termasuk `tests/Feature/AccessControlTest.php`.
- Belum dikerjakan: foto selfie dan surat dokter masih di storage publik (bagian 2.1), dan foto yatim (1.3).

---

## 8. Ringkasan

Sistem sudah tertata dengan baik: fitur lengkap, alur absen mobile jelas, dan test lulus. Namun ada empat bug yang terkonfirmasi, dua di antaranya bisa membuat HR tidak bisa menyetujui koreksi dan admin cabang bisa melampaui batas cabangnya. Risiko keamanan terbesar ada di penyimpanan foto dan surat dokter yang bisa diakses publik.
