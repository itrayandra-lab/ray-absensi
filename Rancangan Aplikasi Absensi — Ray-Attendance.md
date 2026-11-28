# Rancangan Aplikasi Absensi — Ray-Attendance

Nov 28, 2026 · @Iman

Benchmark: EquipERP (software-hrm-terbaik). Lingkup: internal, multi-cabang. Verifikasi: GPS + foto selfie. Platform: Web (admin) + Mobile app (karyawan).

## 1. Ringkasan Benchmark: EquipERP

Dari halaman iklan EquipERP (software-hrm-terbaik), modul absensinya terdiri dari: Attendance Flow, My Attendance, Manage Attendance, Import Employee Working Calendar, Reporting, dan Configuration. Klaim utama: pencatatan real-time untuk mengurangi kecurangan, dengan verifikasi face recognition + GPS (tidak disebutkan geofencing atau QR code). Karyawan bisa absen dari mana saja (remote), dan cuti terhubung dalam satu dashboard dengan reminder otomatis.

Shift management: kalender harian/per-jam, penjadwalan shift round-robin, auto-replacement untuk shift kosong, serta klaim tidak ada bentrok jadwal dan kepatuhan jam kerja-istirahat.

Reporting: modul laporan absensi khusus plus klaim "AI analyst" untuk pola absensi/cuti. Integrasi: data karyawan sync otomatis ke payroll & reimbursement, tapi tidak ada daftar integrasi pihak ketiga dan tidak ada harga publik — hanya free trial dan konsultasi.

**Catatan:** ini halaman marketing, jadi sebagian klaim (AI analyst, "10.000+ laporan") kemungkinan generik dan perlu dicek lewat demo langsung sebelum dijadikan acuan teknis.

## 2. Lingkup & Target Ray-Attendance

- **Pengguna:** internal, 1 perusahaan dengan beberapa cabang/titik lokasi kerja.
- **Verifikasi absensi:** GPS (validasi radius lokasi) + foto selfie (bukti kehadiran, dicek manual/approval oleh admin — tanpa face recognition otomatis di tahap awal).
- **Platform:** dashboard web untuk HR/admin tiap cabang + aplikasi mobile (Android minimal, iOS menyusul) untuk karyawan.
- **Perbedaan sikap dari EquipERP:** tidak perlu multi-tenant/billing karena internal, tapi tetap perlu isolasi data & laporan per cabang (bukan per klien).

## 3. Modul & Fitur Utama

1. **Attendance (inti)** — check-in/out dengan GPS + selfie, status (tepat waktu/telat/lembur/alpha), approval koreksi absensi.
2. **My Attendance (karyawan)** — riwayat absensi pribadi, pengajuan izin/cuti/sakit, pengajuan koreksi jam.
3. **Manage Attendance (admin/HR)** — monitoring real-time semua cabang, approval koreksi & izin, export laporan.
4. **Shift & Jadwal Kerja** — kalender shift per cabang, penugasan shift per karyawan, rotasi shift, cuti bersama/hari libur nasional per cabang (bisa beda-beda).
5. **Reporting** — rekap bulanan per karyawan/cabang, rekap keterlambatan & lembur, export Excel/PDF.
6. **Konfigurasi** — jam kerja per cabang, radius GPS per lokasi cabang, toleransi keterlambatan, hari kerja/libur.
7. **Notifikasi** — reminder absen, reminder pengajuan izin, alert ke HR jika ada anomali (absen di luar radius, lupa check-out).

## 4. Alur Check-in / Check-out

1. Karyawan buka app mobile, tekan "Check-in".
2. App ambil koordinat GPS device + buka kamera depan untuk foto selfie (timestamp & lokasi ter-embed otomatis, bukan dari galeri — cegah upload foto lama).
3. Sistem hitung jarak koordinat karyawan ke titik cabang tempat ia terdaftar (atau cabang terdekat jika ada aturan fleksibel). Jika di luar radius (misal >100m, dikonfigurasi per cabang) — absen tetap tercatat tapi diberi flag "di luar radius" untuk direview admin.
4. Status otomatis dihitung dari jam check-in vs jam kerja cabang (tepat waktu / terlambat + durasi).
5. Karyawan check-out dengan proses sama di akhir shift; jika lupa check-out, sistem kirim reminder dan admin bisa lihat sebagai "belum check-out" di dashboard.
6. Semua absen dengan flag anomali (luar radius, foto tidak jelas, lupa check-out) masuk antrian approval HR sebelum terhitung final di laporan.

## 5. Manajemen Multi-Cabang

- Setiap cabang punya: nama, alamat, koordinat GPS pusat, radius toleransi, jam kerja/shift default, dan daftar hari libur sendiri.
- Karyawan terdaftar di satu cabang utama (home branch), tapi bisa diizinkan absen di cabang lain untuk kasus dinas/pindah tugas sementara (admin assign manual).
- Role admin berjenjang: **Super Admin** (lihat semua cabang), **Admin Cabang** (hanya kelola & approval cabangnya sendiri).
- Laporan bisa di-filter per cabang atau digabung (konsolidasi pusat) untuk kebutuhan payroll gabungan.

## 5b. Template Jam Kerja (Work Schedule)

Jam kerja tidak diatur satu per satu per karyawan. Admin membuat **template jam kerja** sekali, lalu setiap karyawan cukup dipilihkan satu template saat dibuat.

- **Contoh template:**
  - `Pabrik`: Senin–Jumat, 08:00–17:00
  - `Marketing`: Senin–Sabtu, 09:00–17:00
- **Isi template:** nama, hari kerja (pilihan hari Senin–Minggu), jam mulai, jam selesai, dan toleransi keterlambatan (opsional, default per template).
- **Alur membuat karyawan baru:** isi data karyawan → pilih cabang utama → pilih template jam kerja. Selesai, tanpa mengisi jam kerja manual.
- **Perubahan template** (misalnya jam pabrik diubah jadi 07:30) otomatis berlaku untuk semua karyawan yang memakai template tersebut.
- **Pengecualian per karyawan** tetap bisa dilakukan dengan memilih template lain. Tidak ada override jam per karyawan, supaya data tetap rapi dan mudah diaudit.
- **Hari libur** (nasional atau cabang) tetap dikelola di entitas Holiday dan berlaku di atas template jam kerja. Hari yang bukan hari kerja di template dianggap libur.
- **Interaksi dengan shift:** template jam kerja adalah default untuk karyawan. Fitur shift (Fase 2) hanya dipakai untuk unit yang bergilir, dan akan menggantikan template untuk tanggal tertentu.

## 5c. Struktur Holding & Multi-Perusahaan

- **Hierarki:** Holding → Perusahaan (company) → Cabang/titik lokasi (branch). Satu holding bisa punya banyak perusahaan.
- **Karyawan terdaftar di satu perusahaan** (company_id). Ia tidak berpindah perusahaan lewat absensi.
- **Absen lintas perusahaan:** karyawan dari perusahaan A boleh absen di titik perusahaan B (dan titik lain) bila titik itu didaftarkan sebagai **lokasi izin** untuk karyawan tersebut.
  - Lokasi izin diatur per karyawan oleh admin (relasi many-to-many `employee_branch_access`), selain cabang utamanya.
  - Absen di cabang utama tetap tanpa izin tambahan. Absen di titik yang tidak diizinkan tetap ditolak atau ditandai luar radius.
  - Absen di lokasi izin dari perusahaan lain tetap dicatat dengan `branch_id` lokasi tempat absen, supaya laporan perusahaan bisa membedakan asal karyawan dan lokasi absennya.
- **Peran admin:**
  - Super admin holding melihat dan mengelola semua perusahaan.
  - Admin perusahaan hanya mengelola karyawan, cabang, dan review di perusahaannya.
  - Admin cabang hanya di cabangnya (seperti sekarang).
- **Template jam kerja, divisi, dan jabatan** bisa dibuat di level holding (dipakai banyak perusahaan) atau per perusahaan. *Asumsi:* di level holding, dengan opsi per perusahaan.

## 5d. Koreksi Absensi (Lupa / Terlewat)

- Karyawan bisa mengajukan **koreksi absen** untuk tanggal sebelumnya: lupa check-in, lupa check-out, atau absen tidak tercatat karena sinyal atau HP.
- Pengajuan berisi tanggal, jenis koreksi (check-in / check-out / keduanya), jam yang diklaim, alasan, dan lampiran opsional (foto atau dokumen).
- Koreksi masuk antrian approval admin cabang atau perusahaan. Setelah disetujui, data absen diperbarui dan jejak perubahan disimpan (siapa mengajukan, siapa menyetujui, kapan).
- *Asumsi:* batas pengajuan mundur maksimal 7 hari, dan koreksi tidak bisa mengubah absen yang sudah approved tanpa pengajuan baru.

## 5e. Dinas Luar Kota

- Karyawan atau atasannya membuat **pengajuan dinas**: tanggal mulai–selesai, tujuan kota, alasan, dan approval atasan/HR sebelum tanggal dinas.
- Selama masa dinas yang disetujui, check-in/out **tidak dibatasi radius**. Lokasi GPS tetap direkam sebagai bukti.
- Hari dinas tercatat dengan status **dinas** (bukan hadir biasa), sehingga rekap bisa memisahkan jumlah hari dinas.
- Check-in di luar masa dinas yang disetujui tetap berlaku aturan radius biasa.
- *Asumsi:* dinas tidak memakai lokasi tujuan sebagai radius, cukup koordinat GPS sebagai catatan.

## 5f. Data Master Dikelola di Sistem Ini

- Perusahaan, divisi, dan karyawan **dikelola penuh di aplikasi absensi**. Tidak ada sinkronisasi dari database ERP.
- Data perusahaan dan divisi awal berasal dari salinan ERP dan sekarang bisa diedit atau ditambah di menu **Perusahaan** dan **Divisi** (super admin).
- Karyawan dibuat lewat menu **Karyawan**: NIK, nama, perusahaan, divisi, kontak, status (Aktif, Resign, Diberhentikan), tanggal masuk. Pengaturan absensi (cabang, template jam kerja, jabatan, akun login) bisa diisi saat membuat atau nanti.
- Karyawan yang belum punya cabang dan jam kerja tidak bisa absen. Halaman absen menampilkan alasannya.
- Admin cabang hanya melihat dan mengelola karyawan di cabangnya.
- Karyawan dengan status selain Aktif tidak bisa absen.

## 6. Model Data (Entitas Utama)

| Entitas | Field Kunci |
| --- | --- |
| Holding | id, nama |
| Company (Perusahaan) | id, holding\_id, nama |
| Branch (Cabang / titik lokasi) | id, company\_id, nama, alamat, lat, lng, radius\_meter |
| EmployeeBranchAccess (lokasi izin) | employee\_id, branch\_id |
| AttendanceCorrection (koreksi) | id, employee\_id, tanggal, jenis, jam\_klaim, alasan, status\_approval, approved\_by |
| BusinessTrip (dinas luar kota) | id, employee\_id, tanggal\_mulai, tanggal\_selesai, tujuan, alasan, status\_approval |
| WorkSchedule (Template Jam Kerja) | id, nama, hari\_kerja (mis. Sen–Jum), jam\_mulai, jam\_selesai, toleransi\_menit |
| Department (Divisi) | id, nama |
| Position (Jabatan) | id, nama |
| Employee | id, nama, company\_id, branch\_id (home), department\_id (nullable), position\_id (nullable), work\_schedule\_id, role |
| Shift | id, branch\_id, nama\_shift, jam\_mulai, jam\_selesai |
| ShiftAssignment | employee\_id, shift\_id, tanggal |
| Attendance | id, employee\_id, branch\_id, waktu\_checkin, lat/lng\_checkin, foto\_checkin\_url, waktu\_checkout, lat/lng\_checkout, foto\_checkout\_url, status, flag\_anomali |
| LeaveRequest | id, employee\_id, jenis (cuti/izin/sakit), tanggal\_mulai, tanggal\_selesai, status\_approval |
| Holiday | id, branch\_id (nullable=nasional), tanggal, keterangan |

## 7. Arsitektur Teknis (Saran Awal)

- **Backend:** REST/GraphQL API (Laravel/Node.js) + database relasional (PostgreSQL/MySQL) untuk data terstruktur di atas.
- **Mobile app:** Flutter atau React Native (satu codebase Android+iOS), akses GPS & kamera native, upload foto terkompresi ke object storage (S3-compatible).
- **Web dashboard:** React/Vue untuk admin, dengan peta sederhana menampilkan titik absen vs titik cabang (bantu review anomali).
- **Keamanan lokasi:** validasi GPS di server (bukan percaya koordinat mentah dari app saja) + deteksi mock-location dasar di app untuk cegah fake GPS.
- **Background job:** cron harian untuk rekap status (alpha otomatis jika tidak ada check-in sampai jam tertentu), reminder push notification.

## 8. Perbandingan dengan EquipERP

| Aspek | EquipERP | Ray-Attendance (rancangan) |
| --- | --- | --- |
| Verifikasi | Face recognition + GPS | GPS + foto selfie (approval manual) |
| Skala | Multi-tenant (dijual ke banyak klien) | Internal, multi-cabang satu perusahaan |
| Shift | Round-robin, auto-replacement | Shift per cabang, assignment manual (auto-replacement bisa jadi fase 2) |
| Reporting | Modul reporting + klaim AI analyst | Reporting rekap standar dulu, analitik lanjutan di fase 2 |
| Integrasi | Payroll & reimbursement internal modul mereka | Perlu didefinisikan: integrasi ke payroll yang sudah dipakai perusahaan |
| Harga | Tidak dipublikasikan, demo per band karyawan | N/A (internal, bukan produk dijual) |

## 9. Roadmap Bertahap

- [ ] **MVP (Fase 1):** check-in/out GPS+selfie, master data cabang & karyawan, approval anomali manual, laporan rekap bulanan sederhana (export Excel), dashboard web admin per cabang.
- [ ] **Fase 2:** manajemen shift & jadwal kerja, pengajuan izin/cuti terintegrasi, notifikasi reminder, peta anomali di dashboard.
- [ ] **Fase 3:** integrasi payroll, laporan analitik (pola keterlambatan, tren per cabang), opsi face recognition jika dibutuhkan untuk perketat verifikasi.
- [ ] **Fase 4 (opsional):** app offline-mode untuk lokasi dengan sinyal lemah, audit log lengkap, multi-level approval.
