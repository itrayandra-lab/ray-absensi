# Checklist QA UI/UX Humora — Super Admin (termasuk Dashboard)

Cara pakai: centang `[x]` kalau lulus. Tandai 🤔 kalau jalan tapi membingungkan, 🎨 kalau visual tidak rapi, 🔒 kalau terkait hak akses.
Perangkat: utamakan desktop (1280px) dan laptop kecil (1024px), lalu cek tablet (768px) dan HP (375px), karena HR sering membuka dari HP.

## 0. Persiapan
- [ ] Akun Super Admin, HR, Admin Cabang (punya cabang), Admin Cabang tanpa cabang, dan Karyawan (untuk uji batas akses).
- [ ] Data uji: ≥2 perusahaan, ≥3 cabang, ≥30 karyawan, absen bulan ini dan bulan lalu, pengajuan berstatus Menunggu/Disetujui/Ditolak, absen "perlu persetujuan".
- [ ] Satu set data kosong (instalasi baru) untuk uji empty state.

## 1. Login, Home, dan Navigasi
- [ ] Super Admin login → masuk Home. Dashboard dibuka dari menu Profil.
- [ ] Sidebar desktop: semua menu terlihat, grup rapi, menu aktif jelas, badge jumlah (Persetujuan Absensi, Persetujuan Pengajuan) akurat.
- [ ] Mobile: drawer membuka/menutup, bisa ditutup dengan ketuk di luar, tidak ada konten tertutup.
- [ ] Home menampilkan grup menu admin (Absensi, Data & Pengaturan, Akses) sesuai hak akses.
- [ ] 🤔 Dari Home, apakah jelas bedanya Home dan Dashboard?
- [ ] 🎨 Ikon menu konsisten, label tidak terpotong, urutan menu masuk akal.
- [ ] Breadcrumb/judul halaman dan tombol Kembali konsisten di semua halaman.

## 2. Dashboard Super Admin
- [ ] Kartu "Perlu tindakan" (absen perlu persetujuan, pengajuan menunggu, dan lainnya): angka benar dibandingkan data asli.
- [ ] Klik kartu → membuka halaman yang tepat, dengan filter yang sesuai.
- [ ] Status hari ini (hadir, terlambat, belum absen, izin/cuti) sesuai data.
- [ ] Filter periode/cabang/perusahaan (kalau ada) mengubah angka dengan benar; reset berfungsi.
- [ ] Data kosong (tidak ada absen hari ini) → tampilan tetap rapi.
- [ ] 🎨 Kartu sejajar, angka besar terbaca, tidak ada angka terpotong di layar kecil.
- [ ] 🎨 Grafik/progress (kalau ada) punya label dan tidak hanya dibedakan lewat warna.
- [ ] Waktu muat Dashboard wajar dengan data banyak (< 3 detik di lokal).
- [ ] 🔒 Karyawan tanpa izin `dashboard.view` yang membuka `/dashboard` → 403 rapi.

## 3. Persetujuan Absensi
- [ ] Daftar absen yang perlu persetujuan: filter (tanggal, cabang, status), pencarian, dan halaman berikutnya.
- [ ] Detail: jam, jarak dari titik cabang, foto selfie bisa dibuka besar, catatan sistem terbaca.
- [ ] Setujui / Tolak satuan; Tolak mewajibkan alasan? Pesan sukses jelas.
- [ ] Persetujuan massal: pilih semua, pilih sebagian, hitungan terpilih tampil, konfirmasi sebelum diproses.
- [ ] Data yang sudah diputuskan hilang dari antrean; badge sidebar ikut berkurang.
- [ ] 🤔 Setelah keputusan, apakah jelas siapa/kapan yang memutuskan?
- [ ] Absen dengan kunci cut-off aktif → tidak bisa diubah, pesannya jelas.

## 4. Persetujuan Pengajuan (Koreksi, Dinas, Izin & Cuti, Lembur)
- [ ] Daftar per jenis dan filter status; label status standar (Menunggu persetujuan, Disetujui, Ditolak).
- [ ] Setujui/Tolak satuan dan massal; catatan penolakan terkirim ke karyawan (cek di akun karyawan).
- [ ] Lampiran bisa dibuka; file besar tidak merusak layout.
- [ ] 🔒 Admin Cabang hanya melihat pengajuan cabangnya; Admin Cabang tanpa cabang → 403.
- [ ] 🔒 Punya `submissions.review` tetapi tanpa `overtime.review` → tab Lembur tidak bisa diputuskan.
- [ ] Setelah Setujui, dampaknya terlihat: koreksi mengubah absen, izin/cuti memengaruhi status di riwayat/rekap.

## 5. Log Absensi
- [ ] Daftar, filter (tanggal, karyawan, cabang, status), dan pencarian bekerja bersama.
- [ ] Kolom: jam masuk/pulang, durasi, status berlabel standar, tidak ada nilai mentah database.
- [ ] Edit log (Super Admin): validasi jam, alasan perubahan wajib, tersimpan, tampil di log.
- [ ] 🔒 HR tanpa `attendance.logs.edit` tidak melihat tombol Edit dan tidak bisa membuka URL edit.
- [ ] Tabel besar: bisa dibaca di laptop kecil tanpa terpotong; di HP berubah jadi kartu/scroll yang wajar. 🎨

## 6. Data Karyawan
- [ ] Daftar: pencarian, filter (perusahaan, cabang, divisi, status), urutan, jumlah per halaman.
- [ ] Tambah: semua kolom wajib divalidasi (ID karyawan unik, email unik, tanggal masuk, cabang absen, jam kerja).
- [ ] Edit: data lama terisi benar; simpan berhasil; perubahan cabang/jam kerja berlaku di akun karyawan.
- [ ] Ubah status ke Nonaktif / Resign / Diberhentikan → karyawan tidak bisa absen dan melihat pesan yang jelas.
- [ ] Hapus: ada konfirmasi "tidak dapat dikembalikan"; apa yang terjadi pada data absen terkait? 🤔
- [ ] Dropdown dengan pencarian (perusahaan/cabang) memudahkan saat datanya banyak. 🎨
- [ ] Impor/ekspor karyawan (kalau tersedia) → format dan error baris jelas.

## 7. Data Master
- [ ] **Perusahaan:** tambah, edit, hapus (dengan dependensi), kode unik.
- [ ] **Divisi, Jabatan:** tambah, edit, hapus; apa yang terjadi bila sedang dipakai karyawan?
- [ ] **Cabang & Radius:** titik peta, radius, simpan; cek di HP karyawan bahwa radius benar. 🎨 Peta tampil penuh dan bisa digeser di layar sentuh.
- [ ] **Pengaturan Jam Kerja:** hari kerja, jam masuk/pulang, toleransi terlambat; lintas tengah malam (shift) ditangani? 🤔
- [ ] **Hari Libur:** libur nasional dan libur khusus cabang; tanggal ganda ditolak; efek ke status absen (Libur, bukan Alpa).
- [ ] **Pengumuman:** buat, tampil di Home karyawan, hapus, batas jumlah tampil, teks panjang.
- [ ] **Lokasi Event:** satu cabang, rentang tanggal; semua karyawan bisa absen di sana hanya dalam rentang itu.
- [ ] Semua form: pesan validasi Indonesia, tombol Simpan/Batal konsisten, kembali ke daftar setelah simpan, pesan sukses.

## 8. Kunci Absensi (cut-off payroll)
- [ ] Atur tanggal kunci; absen/pengajuan sebelum tanggal itu tidak bisa diubah (cek di admin dan karyawan).
- [ ] 🤔 Apakah jelas apa dampak mengunci, dan apakah ada konfirmasi sebelum mengunci?
- [ ] Bisa membuka kunci? Siapa yang boleh? Tercatat?

## 9. Laporan
- [ ] **Rekap Bulanan:** pilih bulan/cabang/perusahaan; angka cocok dengan Log Absensi untuk 2–3 karyawan sampel (hadir, terlambat, Alpa, Izin & Cuti, Dinas, lembur).
- [ ] **Export Excel:** file terunduh, header berbahasa standar (Izin & Cuti, Alpa, Lupa Work Off, Menunggu Persetujuan), angka sama dengan layar, buka di Excel/Sheets tanpa error karakter.
- [ ] Data banyak → export tidak timeout.
- [ ] 🔒 Tanpa `reports.export` tombol Export tersembunyi dan URL-nya 403.

## 10. Pengguna & Akses, Role & Hak Akses
- [ ] **Pengguna:** daftar, cari, edit role, atur cabang (Admin Cabang), reset password; ada konfirmasi dan pesan sukses.
- [ ] Reset password: password baru tampil/terkirim dengan aman, karyawan bisa login lalu wajib/boleh menggantinya.
- [ ] Super Admin tidak bisa tidak sengaja mencabut aksesnya sendiri. 🤔
- [ ] **Role:** buat role baru, centang hak akses, simpan, lalu login sebagai user dengan role itu → menu sesuai.
- [ ] Daftar hak akses mudah dipahami (nama dan deskripsi Indonesia, dikelompokkan). 🎨
- [ ] Mengubah role bawaan tidak ikut tertimpa saat deploy/sinkron.
- [ ] 🔒 Matriks uji (login satu per satu): Super Admin, HR, Admin Cabang, Karyawan. Buka semua URL `/admin/...` dan pastikan yang tidak berhak mendapat 403, bukan halaman kosong atau error 500.

## 11. Konsistensi Visual (semua halaman admin)
- [ ] 🎨 Tabel: header sticky/jelas, baris tidak terlalu rapat, aksi (Edit/Hapus) konsisten letaknya dan ikonnya.
- [ ] 🎨 Filter bar: urutan, lebar, dan tombol Filter/Reset konsisten.
- [ ] 🎨 Paginasi: teks Indonesia, tampil benar, tidak terpotong di HP.
- [ ] 🎨 Badge status: warna dan teks seragam di semua halaman.
- [ ] 🎨 Form: label, placeholder, pesan error di posisi yang sama; kolom wajib ditandai.
- [ ] 🎨 Tombol: primer/sekunder/bahaya (hapus) berbeda jelas; tombol Hapus tidak berdekatan dengan Simpan.
- [ ] 🎨 Kartu/ruang kosong: tidak ada area kosong besar atau elemen melayang.
- [ ] 🎨 Layar 1024px dan 768px: tabel tidak keluar halaman; sidebar tidak memakan terlalu banyak ruang.
- [ ] Fokus keyboard (Tab) terlihat; urutan wajar; ikon-tombol punya label.

## 12. Bahasa & Istilah
- [ ] Tidak ada istilah lama: Check-in/out, Approval/Approve, Permission, Beranda, Alpha, Flag.
- [ ] Work On / Work Off konsisten di tabel, filter, ekspor, notifikasi.
- [ ] Empty state: "Data tidak ditemukan. Coba gunakan filter lainnya." dan variannya terasa pas.
- [ ] Konfirmasi hapus: "Data yang dihapus tidak dapat dikembalikan." muncul di semua tombol hapus.
- [ ] Halaman error (403, 404, 419, 500) berbahasa Indonesia.

## 13. Kondisi ekstrem
- [ ] 1.000+ karyawan / 10.000+ log absen: halaman daftar, pencarian, dan laporan tetap responsif.
- [ ] Dua admin memutuskan pengajuan yang sama bersamaan → tidak dobel, pesan jelas.
- [ ] Sesi habis di tengah form panjang → pesan jelas, isian tidak hilang diam-diam.
- [ ] Nama/kode sangat panjang, karakter khusus, emoji → tampil dan tersimpan benar, tidak merusak layout atau ekspor.
- [ ] Klik ganda Simpan/Setujui → tidak tercatat dua kali.

## 14. Uji alur sebagai HR baru (🤔)
Beri tugas ke 1–2 HR yang belum pernah memakai Humora, tanpa bantuan. Catat hambatan.
- [ ] "Tambah karyawan baru dan atur agar bisa absen." 
- [ ] "Setujui semua absen yang menunggu hari ini."
- [ ] "Karyawan lupa Work Off kemarin, perbaiki absennya."
- [ ] "Buat pengumuman libur bersama."
- [ ] "Ambil rekap bulan lalu untuk payroll."
- [ ] "Beri Admin Cabang akses ke cabangnya saja."

## Temuan awal dari pembacaan kode (belum dibuktikan)
1. 🤔 Home dan Dashboard dua halaman berbeda; Dashboard hanya dibuka dari Profil, jadi mungkin tidak ditemukan oleh admin baru.
2. 🤔 "Hapus" pada karyawan/master: perlu dicek dependensinya (absen, pengajuan) dan pesan saat gagal.
3. 🔒 `attendance.logs.view` dan `attendance.logs.edit` terpisah; pastikan tombol dan URL konsisten.
4. 🎨 Banyak tabel admin; risiko terbesar adalah tampilan di 768px dan HP.
5. 🤔 Kunci absensi: dampaknya besar, perlu konfirmasi dan penjelasan.

## Template temuan
```
ID: QA-A-001
Halaman / langkah:
Akun (role) & perangkat/browser:
Yang terjadi:
Yang diharapkan:
Jenis: Fungsi / Visual 🎨 / Membingungkan 🤔 / Hak akses 🔒 / Bahasa
Tingkat: Blocker / Tinggi / Sedang / Rendah
Bukti: (screenshot / rekaman layar)
```
