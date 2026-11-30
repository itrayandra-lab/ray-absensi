# Analisis Form Input – Ray-Attendance

Daftar seluruh kolom isian di aplikasi, dengan penanda kolom wajib <span style="color:red">\*</span>.

Keterangan:
- <span style="color:red">\*</span> = **wajib diisi** (ditandai `required` di form dan/atau divalidasi di server).
- Tanpa tanda = **opsional**.
- *Wajib jika...* = wajib hanya pada kondisi tertentu.
- Sumber: view di `resources/views/` dan aturan validasi di `app/Http/Controllers/` serta `app/Http/Requests/`.

---

## A. Form karyawan

### A1. Login (`auth/login`)

| Kolom | Tipe | Wajib |
|---|---|---|
| ID karyawan atau email | teks | <span style="color:red">\*</span> |
| Password | password | <span style="color:red">\*</span> |
| Ingat saya | checkbox | – |

### A2. Daftar akun karyawan (`auth/register`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Nama karyawan (pilih dari daftar) | pilihan | <span style="color:red">\*</span> |
| ID karyawan | tampilan saja, bukan isian | – |
| Password (minimal 8 karakter) | password | <span style="color:red">\*</span> |
| Ulangi password | password | <span style="color:red">\*</span> |

### A3. Absen check-in / check-out (`absen/show`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Foto selfie (dari kamera, JPEG, maks 5 MB) | kamera | <span style="color:red">\*</span> |
| Lokasi GPS (latitude dan longitude, terisi otomatis) | otomatis | <span style="color:red">\*</span> |

### A4. Pengajuan koreksi absen (`pengajuan/index`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Tanggal | tanggal | <span style="color:red">\*</span> |
| Yang dikoreksi (masuk / pulang / keduanya) | pilihan | <span style="color:red">\*</span> |
| Jam masuk | jam | <span style="color:red">\*</span> *wajib jika koreksi masuk atau keduanya* |
| Jam pulang | jam | <span style="color:red">\*</span> *wajib jika koreksi pulang atau keduanya* |
| Alasan | teks panjang, maks 500 karakter | <span style="color:red">\*</span> |
| Lampiran (JPG, PNG, PDF, maks 5 MB) | file | – |

### A5. Pengajuan dinas luar kota (`pengajuan/index`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Mulai | tanggal | <span style="color:red">\*</span> |
| Selesai | tanggal | <span style="color:red">\*</span> |
| Tujuan (kota) | teks, maks 150 karakter | <span style="color:red">\*</span> |
| Keperluan | teks panjang, maks 500 karakter | – |

### A6. Pengajuan izin, cuti, atau sakit (`pengajuan/index`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Jenis (cuti / izin / sakit) | pilihan | <span style="color:red">\*</span> |
| Mulai | tanggal | <span style="color:red">\*</span> |
| Selesai | tanggal | <span style="color:red">\*</span> |
| Keterangan | teks panjang, maks 500 karakter | – |
| Surat dokter atau lampiran (JPG, PNG, PDF, maks 5 MB) | file | – |

### A7. Profil: data akun (`profile/partials/update-profile-information-form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Nama | teks, maks 255 karakter | <span style="color:red">\*</span> |
| Email | email, maks 255 karakter | <span style="color:red">\*</span> |

### A8. Profil: ganti password (`profile/partials/update-password-form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Password saat ini | password | <span style="color:red">\*</span> |
| Password baru | password | <span style="color:red">\*</span> |
| Konfirmasi password baru | password | <span style="color:red">\*</span> |

### A9. Profil: hapus akun (`profile/partials/delete-user-form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Password | password | <span style="color:red">\*</span> |

---

## B. Form admin (Super Admin dan Admin Cabang)

### B1. Karyawan (`admin/employees/form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| ID karyawan (kode karyawan, maks 30 karakter, unik) | teks | <span style="color:red">\*</span> |
| Nama lengkap (maks 100 karakter) | teks | <span style="color:red">\*</span> |
| Perusahaan | pilihan | <span style="color:red">\*</span> |
| Divisi | pilihan | – |
| Email kontak | email | – |
| Telepon | teks | – |
| Status (Active / Resigned / Terminated) | pilihan | <span style="color:red">\*</span> |
| Tanggal masuk | tanggal | – |
| Template jam kerja | pilihan | – |
| Jabatan | pilihan | – |
| Email login | email | – |
| Password awal (minimal 8 karakter) | password | – |

### B2. Cabang dan radius absen (`admin/branches/form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Perusahaan yang bisa absen di cabang ini | centang, minimal satu | <span style="color:red">\*</span> |
| Nama cabang / titik lokasi (maks 100 karakter) | teks | <span style="color:red">\*</span> |
| Radius absen (meter, 10–5000) | angka | <span style="color:red">\*</span> |
| Alamat (maks 255 karakter) | teks | – |
| Latitude (-90 s.d. 90) | angka | <span style="color:red">\*</span> |
| Longitude (-180 s.d. 180) | angka | <span style="color:red">\*</span> |

### B3. Perusahaan (`admin/companies/form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Kode (maks 10 karakter, unik) | teks | <span style="color:red">\*</span> |
| Nama perusahaan (maks 255 karakter) | teks | <span style="color:red">\*</span> |
| Alamat | teks panjang | – |
| Email | email | – |
| Telepon (maks 20 karakter) | teks | – |

### B4. Divisi (`admin/divisions/form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Kode (maks 10 karakter, unik) | teks | <span style="color:red">\*</span> |
| Nama divisi (maks 255 karakter) | teks | <span style="color:red">\*</span> |

### B5. Jabatan (`admin/masters/form`, dipakai juga untuk data master lain)

| Kolom | Tipe | Wajib |
|---|---|---|
| Nama (maks 100 karakter, unik) | teks | <span style="color:red">\*</span> |

### B6. Template jam kerja (`admin/work-schedules/form`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Nama template | teks | <span style="color:red">\*</span> |
| Toleransi terlambat (menit, 0–180) | angka | <span style="color:red">\*</span> |
| Hari kerja | centang, minimal satu hari | <span style="color:red">\*</span> |
| Jam masuk (per hari yang dicentang) | jam | <span style="color:red">\*</span> *wajib untuk hari yang dicentang* |
| Jam pulang (per hari yang dicentang, harus setelah jam masuk) | jam | <span style="color:red">\*</span> *wajib untuk hari yang dicentang* |

### B7. Hari libur (`admin/holidays/index`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Tanggal | tanggal | <span style="color:red">\*</span> |
| Nama libur (maks 150 karakter) | teks | <span style="color:red">\*</span> |
| Berlaku untuk (nasional / cabang) | pilihan | <span style="color:red">\*</span> |
| Cabang | pilihan | <span style="color:red">\*</span> *wajib jika berlaku untuk cabang* |

### B8. Edit log absen, khusus Super Admin (`admin/logs/edit`)

| Kolom | Tipe | Wajib |
|---|---|---|
| Jam masuk | tanggal dan jam | – (boleh dikosongkan) |
| Jam pulang | tanggal dan jam | – (tidak boleh lebih awal dari jam masuk) |
| Status kehadiran (tepat waktu / terlambat / dinas) | pilihan | <span style="color:red">\*</span> |
| Status approval | pilihan | <span style="color:red">\*</span> |
| Catatan approval (maks 255 karakter) | teks | – |
| Alasan perubahan (minimal 5 karakter, maks 255) | teks | <span style="color:red">\*</span> |

### B9. Review absen dan persetujuan pengajuan (tombol keputusan)

| Kolom | Tipe | Wajib |
|---|---|---|
| Keputusan (setujui / tolak) | tombol pilihan | <span style="color:red">\*</span> |
| Catatan (maks 255 karakter) | teks | – |

---

## C. Catatan temuan

1. **Halaman daftar akun** (`auth/register`) menulis "buat email dan password", tetapi akun dibuat tanpa email dan login memakai ID karyawan. Teks ini sebaiknya diperbaiki.
2. **Jam masuk dan jam pulang pada koreksi absen** tidak selalu wajib. Kolom yang wajib tergantung pilihan "Yang dikoreksi". Pengguna perlu diberi tahu hal ini lewat tanda kondisional, seperti yang sudah ditandai di tabel A4.
3. **Kolom Keperluan (dinas)** dan **Keterangan (izin, cuti, sakit)** tidak wajib di server. Kolom ini ditulis opsional di tabel.
4. **Alasan perubahan** pada edit log absen wajib diisi dan minimal 5 karakter.
5. **Password awal** di form karyawan (B1) tidak wajib, tetapi jika diisi harus minimal 8 karakter.
