# Checklist QA UI/UX Humora — Employee (HP)

Cara pakai: centang `[x]` kalau lulus. Kalau gagal, tulis di bagian **Temuan** (template di bawah).
Tandai juga dengan 🤔 kalau fungsi jalan tapi **membingungkan**, dan 🎨 kalau **visual tidak rapi**.

## 0. Persiapan
- [ ] HP Android (Chrome) dan, kalau ada, iPhone (Safari). Uji di layar kecil (±360px) dan besar (±412px).
- [ ] Akun A: karyawan lengkap (cabang dan jam kerja sudah diatur).
- [ ] Akun B: karyawan belum diatur cabang/jam kerjanya.
- [ ] Akun C: karyawan Nonaktif/Resign.
- [ ] Akun D: karyawan yang banyak riwayatnya. Akun A saat baru, untuk uji data kosong.
- [ ] Uji di sinyal bagus dan sinyal jelek (matikan Wi-Fi, pakai 4G lemah).
- [ ] Mode terang. Cek juga dengan ukuran font HP dibesarkan (Pengaturan HP → Ukuran font).

## 1. Login
- [ ] Login dengan ID karyawan berhasil → masuk Home.
- [ ] Login dengan email berhasil.
- [ ] Password salah → pesan Indonesia, jelas, kolom ID tetap terisi.
- [ ] Kolom kosong → pesan validasi Indonesia (bukan "Please fill out this field").
- [ ] Tombol Lihat/Sembunyi password berfungsi.
- [ ] Tekan Login dua kali cepat → tidak error, tombol menampilkan "Memproses…".
- [ ] "Lupa password?" ada dan bisa dibuka. 🤔 Apakah alurnya jelas bagi karyawan yang tidak punya email?
- [ ] Keyboard HP tidak menutupi tombol Login. 🎨
- [ ] Logout → tombol Back tidak membuka halaman lama.
- [ ] Buka `/admin/employees` sebagai karyawan → halaman 403 yang rapi, berbahasa Indonesia.

## 2. Home
- [ ] Sapaan sesuai jam (pagi/siang/sore/malam), nama benar.
- [ ] Jam berdetak tiap detik, tanggal berformat Indonesia, jam 24 jam.
- [ ] Kartu Absen masuk/pulang: cek 4 keadaan.
  - [ ] Belum absen → tombol Work On.
  - [ ] Sudah Work On → jam tampil hijau, tombol Work Off muncul.
  - [ ] Sudah Work Off → dua jam terisi, tanpa tombol.
  - [ ] Akun B (belum diatur) → ada pesan yang menjelaskan apa yang harus dilakukan.
- [ ] Grid Semua Menu: 4 kolom rapi, ikon sejajar, label tidak terpotong. 🎨
- [ ] Setiap tile membuka halaman yang benar (Absensi, Riwayat, Koreksi, Izin & Cuti, Lembur, Dinas).
- [ ] Tile Koreksi / Izin & Cuti / Lembur / Dinas membuka tab yang sesuai, bukan tab pertama.
- [ ] Area sentuh tile enak (tidak salah tekan tile sebelahnya).
- [ ] Pengumuman: teks panjang tidak merusak layout; ikon Pengumuman menggulir ke daftar.
- [ ] Notifikasi: tombol "Ajukan koreksi" / "Tandai dibaca" jelas dan berfungsi.
- [ ] Bottom nav (Home / Absensi / Pengajuan / Profil): item aktif jelas, tidak menutupi konten paling bawah. 🎨
- [ ] Scroll sampai bawah: tidak ada ruang kosong aneh, tidak ada konten tertutup bottom nav.

## 3. Absensi — Work On / Work Off (paling kritis)
- [ ] Dari kartu Home: Work On → cek lokasi → foto → berhasil, kembali ke Home dengan pesan sukses.
- [ ] Dari tile/menu Absensi: alurnya sama dan hasilnya sama? 🤔 (lihat Temuan awal no. 1)
- [ ] **GPS**
  - [ ] Izin lokasi diizinkan, di dalam radius → lanjut.
  - [ ] Izin lokasi ditolak → pesan jelas + cara memperbaiki + tombol coba lagi.
  - [ ] GPS HP dimatikan → pesan jelas.
  - [ ] Di luar radius → pesan jelas, menyebut jarak/cabang, dan ada jalan keluar.
  - [ ] Waktu menunggu GPS ada indikator loading (tidak terlihat macet).
- [ ] **Kamera/selfie**
  - [ ] Izin kamera ditolak → pesan jelas.
  - [ ] Pratinjau kamera depan tampil benar, tidak terbalik/gepeng. 🎨
  - [ ] Bisa ulang foto sebelum kirim.
  - [ ] Foto terkirim cepat di sinyal jelek (ukuran sudah dikompres).
- [ ] Hasil: Tepat waktu / Terlambat sesuai jam kerja. Menunggu persetujuan muncul bila memang perlu.
- [ ] Tekan Kirim dua kali → tidak tercatat dua kali.
- [ ] Matikan internet saat kirim → ada pesan jelas, tidak gagal diam-diam.
- [ ] Setelah Work On, kartu di Home langsung berubah. Work Off setelahnya berfungsi.
- [ ] Work On kedua di hari yang sama → ditolak dengan pesan yang jelas.
- [ ] Tekan Back / refresh di tengah alur → tidak error atau bingung.
- [ ] Akun C (Nonaktif/Resign) dan akun B → diberi tahu alasannya, bukan error mentah.

## 4. Riwayat Absensi
- [ ] Bulan berjalan tampil, data benar (jam masuk/pulang, status).
- [ ] Ganti bulan berfungsi; bulan tanpa data → empty state yang ramah.
- [ ] Status memakai label standar (Hadir, Terlambat, Alpa, …), tidak ada nilai mentah ("late", "Active").
- [ ] Tidak perlu geser ke samping (scroll horizontal) untuk membaca. 🎨
- [ ] Baris/kartu mudah dibaca; tanggal dan hari jelas.
- [ ] Dari absen yang bermasalah, ada jalan jelas ke koreksi. 🤔

## 5. Pengajuan
- [ ] Tab (Koreksi / Dinas / Izin & Cuti / Lembur) tidak menutupi isi saat scroll; tab aktif jelas. 🎨
- [ ] Berpindah tab tidak menghilangkan isian di tab lain (atau memang jelas bahwa hilang). 🤔
- [ ] **Setiap form** (4 jenis):
  - [ ] Kolom wajib kosong → pesan Indonesia di kolom yang tepat.
  - [ ] Tanggal di luar sebulan terakhir / tanggal selesai < mulai → ditolak dengan pesan jelas.
  - [ ] Jam selesai < jam mulai (Lembur/Koreksi) → ditolak dengan pesan jelas.
  - [ ] Unggah lampiran: format salah, file terlalu besar, nama file tampil setelah dipilih.
  - [ ] Kirim berhasil → pesan sukses, form kembali kosong, muncul di riwayat dengan status.
  - [ ] Keyboard tidak menutupi kolom yang sedang diisi dan tombol Ajukan.
- [ ] Izin, Cuti, dan Sakit: apakah mudah menemukan dan memilih jenis yang benar? 🤔
- [ ] Riwayat: badge status jelas (Menunggu persetujuan / Disetujui / Ditolak); alasan penolakan terbaca.
- [ ] Pengajuan yang salah isi: adakah cara membatalkan/mengubah? 🤔 (lihat Temuan awal no. 5)
- [ ] Refresh halaman: tab yang terbuka tetap sama.

## 6. Profil
- [ ] Menu Akun, Data karyawan, Keamanan, Logout semua terbuka dan kembali dengan benar.
- [ ] Data karyawan benar (nama, ID, cabang, jam kerja). Kalau ada yang salah, apakah jelas harus bagaimana? 🤔
- [ ] Ganti password: password lama salah, konfirmasi tidak cocok, password terlalu pendek → semua pesannya Indonesia dan jelas.
- [ ] Setelah ganti password berhasil → ada konfirmasi.
- [ ] Logout tidak mudah tersentuh tanpa sengaja. 🤔

## 7. Visual & kerapian (cek di setiap halaman)
- [ ] 🎨 Tidak ada teks terpotong, bertumpuk, atau keluar dari kartu.
- [ ] 🎨 Margin kiri-kanan dan jarak antar kartu konsisten di semua halaman.
- [ ] 🎨 Tombol utama selalu terlihat jelas sebagai tombol utama; ukuran dan bentuk tombol konsisten.
- [ ] 🎨 Ikon satu gaya dan ukurannya seragam; ikon tanpa label bisa dipahami.
- [ ] 🎨 Teks kecil (abu-abu, badge status, label) masih terbaca di luar ruangan / kecerahan layar rendah.
- [ ] 🎨 Status tidak hanya dibedakan warna (ada teks).
- [ ] 🎨 Huruf Plus Jakarta Sans termuat; tidak ada kedipan huruf berubah saat halaman dibuka.
- [ ] 🎨 Layar tidak melebar ke samping (tidak bisa digeser kiri-kanan).
- [ ] 🎨 Putar HP ke landscape (khususnya halaman absen/foto) → masih bisa dipakai.
- [ ] 🎨 iPhone: tidak ada zoom otomatis saat mengetuk kolom isian; bottom nav tidak tertimpa garis home.
- [ ] Elemen yang bisa diketuk terasa merespons (ada efek tekan), loading tidak membuat layar "membeku".

## 8. Bahasa & istilah
- [ ] Tidak ada istilah lama: Check-in, Check-out, Approval, Permission, Beranda, Alpha.
- [ ] Work On / Work Off konsisten di tombol, pesan, notifikasi, riwayat.
- [ ] Judul/menu Title Case; tombol/label/placeholder sentence case.
- [ ] Tidak ada pesan bahasa Inggris (termasuk halaman error 404, 419 sesi habis, 429 terlalu banyak percobaan, 500).
- [ ] Anda menyebut pengguna dengan "Anda"; nada pesan sopan dan konsisten.
- [ ] Pesan error menjelaskan **apa yang harus dilakukan**, bukan hanya "gagal".

## 9. Kondisi ekstrem
- [ ] Sesi habis (diamkan lama, lalu kirim form) → pesan jelas, isian tidak hilang total.
- [ ] Koneksi putus di tengah halaman → tidak tampil error mentah.
- [ ] Nama panjang / catatan panjang → layout tetap rapi.
- [ ] Banyak data (riwayat 1 tahun) → halaman tetap cepat dan bisa di-scroll.
- [ ] Halaman terbuka lama (jam Home) → tetap akurat setelah HP tidur lalu dibuka lagi.

## 10. Kebingungan alur (isi sebagai pengguna baru)
Minta 1–2 karyawan yang belum pernah memakai Humora mengerjakan tugas ini tanpa dibantu. Catat di mana mereka ragu, salah ketuk, atau bertanya.
- [ ] "Absen masuk sekarang." — selesai < 1 menit?
- [ ] "Kemarin Anda lupa absen pulang. Perbaiki." — menemukan Koreksi sendiri?
- [ ] "Ajukan cuti tanggal …" — memilih jenis yang benar?
- [ ] "Cek apakah izin Anda sudah disetujui." — menemukan statusnya?
- [ ] "Lihat jam kerja dan cabang Anda." — menemukan di Profil?
- [ ] "Ganti password." — menemukannya?

## Temuan awal dari pembacaan kode (perlu dibuktikan di HP)
1. 🤔 **Dua pintu masuk absen berbeda.** Kartu Work On/Off di Home membuka alur cek lokasi → foto, sedangkan tile/menu "Absensi" membuka halaman absen lain. Dua alur untuk satu tugas bisa membingungkan dan hasilnya bisa tidak konsisten.
2. 🤔 **Tile Absensi selalu aktif**, walau karyawan belum diatur atau sudah Work Off. Kartu Home sudah menangani keadaan ini, tile belum.
3. 🎨 **Istilah belum seragam:** tab "Koreksi" vs tile "Koreksi Absensi"; badge riwayat "Menunggu" vs standar "Menunggu persetujuan".
4. 🤔 **Empat tile berbeda menuju satu halaman Pengajuan.** Tab dipilih lewat URL (`?jenis=`); cek apakah tombol Back dan refresh berperilaku wajar.
5. 🤔 **Belum ada pembatalan pengajuan** dari sisi karyawan; salah isi hanya bisa menunggu ditolak.
6. 🤔 **Data karyawan hanya dibaca**; tidak ada petunjuk cara meminta perbaikan data ke HR.
7. 🤔 **Lupa password lewat email**, padahal login memakai ID karyawan dan sebagian karyawan mungkin tidak punya email.

## Template temuan
```
ID: QA-001
Halaman / langkah:
Akun & HP (model, browser):
Yang terjadi:
Yang diharapkan:
Jenis: Fungsi / Visual 🎨 / Membingungkan 🤔 / Bahasa
Tingkat: Blocker / Tinggi / Sedang / Rendah
Bukti: (screenshot / rekaman layar)
```
