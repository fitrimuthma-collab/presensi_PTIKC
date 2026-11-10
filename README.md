# SISTEM PRESENSI ONLINE PTIK C 2024

Aplikasi presensi online untuk mahasiswa PTIK C Stambuk 2024. Sistem ini digunakan untuk mengelola data akademik, jadwal perkuliahan, sesi presensi, dan rekap kehadiran mahasiswa.

## Teknologi yang Digunakan

- PHP
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- XAMPP
- Visual Studio Code

## Persyaratan Sistem

- XAMPP dengan Apache dan MySQL.
- Browser web.
- Database MySQL/MariaDB.

## Cara Menjalankan Aplikasi

1. Jalankan Apache dan MySQL melalui XAMPP.
2. Letakkan folder proyek `presensi_PTIKC` di dalam direktori `htdocs`.
3. Buka phpMyAdmin melalui `http://localhost/phpmyadmin`.
4. Buat database bernama `presensi_ptik_c`.
5. Impor file backup database berekstensi `.sql` jika database belum tersedia.
6. Pastikan konfigurasi database pada `config/koneksi.php` sesuai dengan pengaturan lokal.
7. Buka aplikasi melalui:

   `http://localhost/presensi_PTIKC/`

## Hak Akses Pengguna

### Admin
- Mengelola data mahasiswa.
- Mengelola data dosen.
- Mengelola mata kuliah.
- Mengelola jadwal perkuliahan.

### Dosen
- Melihat jadwal mengajar.
- Membuka dan menutup sesi presensi.
- Melihat rekap presensi.
- Melihat bukti foto presensi.
- Mengunduh rekap presensi dalam format Excel.

### Mahasiswa
- Melihat jadwal perkuliahan.
- Melihat sesi presensi yang tersedia.
- Mengirim presensi.
- Mengunggah bukti foto presensi.
- Melihat riwayat presensi.

## Struktur Folder

- `admin/` : halaman pengelolaan data oleh admin.
- `auth/` : proses login dan logout.
- `config/` : konfigurasi koneksi database.
- `dosen/` : halaman dan fitur dosen.
- `mahasiswa/` : halaman dan fitur mahasiswa.
- `proses/` : proses penyimpanan presensi.
- `assets/` : file CSS, JavaScript, dan gambar.
- `uploads/` : penyimpanan bukti foto presensi.

## Database

Nama database: `presensi_ptik_c`

Database menyimpan data pengguna, mahasiswa, dosen, mata kuliah, jadwal, sesi presensi, dan presensi.

## Catatan Keamanan

- Password pengguna disimpan dalam bentuk hash.
- Akses halaman dibatasi berdasarkan role pengguna.
- Presensi ganda pada sesi yang sama dicegah oleh sistem.
- Sesi yang sudah ditutup tidak tersedia untuk presensi mahasiswa.
- Jangan membagikan file backup database atau kredensial akun kepada pihak yang tidak berwenang.

---

**Proyek Sistem Presensi Online PTIK C Stambuk 2024**
