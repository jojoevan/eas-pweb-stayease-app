# StayEase: Aplikasi Reservasi Hotel

Final Project Pemrograman Web 2026

**Tim Radiant**

| NRP | Nama | GitHub | Pembagian Tugas |
|------|------|--------|----------------|
| 5025251026 | Jonathan Evan Roestamadji | [@jojoevan](https://github.com/jojoevan) | Penyusunan konsep aplikasi (nama dan referensi), perancangan database dan struktur aplikasi, perencanaan desain (design dan layout umum), dokumentasi awal (Blogspot), dokumentasi akhir (database, arsitektur, dan integrasi). **Coding:** Database, koneksi, fungsi bantu, layout aplikasi, integrasi sistem, README, dan pengujian. |
| 5025251034 | Ferdyan Dimas Satria | [@ferdimass](https://github.com/ferdimass) | Penyusunan konsep aplikasi (fitur dan pengguna), perancangan alur halaman user, perencanaan desain halaman user, dokumentasi awal (fitur dan alur user), dokumentasi akhir (seluruh fitur user). **Coding:** Autentikasi (login, daftar, logout), beranda, pencarian dan ketersediaan kamar, formulir reservasi, riwayat reservasi, dan pembatalan reservasi. |
| 5025251038 | Jovan Steve Antony | [@Jovanant](https://github.com/Jovanant) | Penyusunan konsep aplikasi (fitur admin aplikasi), perancangan struktur halaman admin, perencanaan desain halaman admin, dokumentasi awal (struktur dan desain admin), dokumentasi akhir (seluruh fitur admin). **Coding:** Dashboard admin, daftar reservasi, check-in, check-out, CRUD tipe kamar, CRUD kamar, dan pengelolaan data tamu. |
| - | AI Agent | - | Membantu penyusunan database, integrasi Front-end dan Back-end, implementasi desain ke CSS, formatter dan merapikan struktur kode, serta debugging aplikasi. |

StayEase adalah aplikasi reservasi untuk satu hotel. Tamu memesan sejumlah kamar per tipe kamar pada rentang tanggal tertentu. Admin menentukan nomor kamar saat check-in, lalu mencatat check-out. Teknologi: HTML, CSS, Bootstrap 5, JavaScript, PHP Native, MySQL (XAMPP).

**Demo tampilan:** https://jojoevan.github.io/eas-pweb-stayease-app/

Demo ini berupa versi statis (GitHub Pages tidak bisa menjalankan PHP dan MySQL). Halaman-halamannya dirender dari aplikasi asli dengan data contoh lewat GitHub Actions ([`.github/workflows/demo-pages.yml`](.github/workflows/demo-pages.yml)) dan dibangun ulang setiap hari. Navigasi, filter, dan login akun demo bisa dicoba, tetapi perubahan data (reservasi, check-in, tambah kamar, dan lain-lain) tidak disimpan. Untuk mencoba semua fitur, jalankan aplikasi di XAMPP.

## Fitur

**Tamu**
- Daftar akun, login, dan logout
- Cek ketersediaan kamar per tipe kamar untuk tanggal check-in dan check-out tertentu
- Membuat reservasi (jumlah kamar per tipe kamar)
- Melihat daftar reservasi sendiri dan membatalkan reservasi yang masih berstatus Dipesan

**Admin**
- Dashboard: kedatangan dan check-out hari ini, serta ringkasan okupansi
- Daftar semua reservasi dengan pencarian, filter status, dan paginasi
- Check-in (memilih nomor kamar) dan check-out
- Kelola tipe kamar beserta foto, kelola kamar, dan lihat data tamu

## Menjalankan aplikasi (XAMPP)

1. Salin folder `app/` ke `C:\xampp\htdocs\` lalu ganti namanya menjadi `stayease`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin, pilih menu **Import**, lalu impor `stayease/db_stayease.sql`. Database `db_stayease` dan data contoh akan dibuat otomatis.
4. Buka http://localhost/stayease.

Koneksi database ada di `app/config/koneksi.php`. Nilai default-nya mengikuti XAMPP: `localhost`, user `root`, tanpa password. Nilai ini bisa ditimpa lewat environment variable `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`.

Tanggal pada data contoh dihitung dari tanggal impor (`CURDATE()`). Karena itu dashboard selalu menampilkan kedatangan dan check-out "hari ini". Untuk mengembalikan data awal, impor ulang file `.sql`.

### Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@example.com | admin123 |
| Tamu | andi.pratama@example.com | tamu1234 |

Tamu contoh lainnya (Budi, Dewi, Siti, Rizky, Putri) memakai password yang sama: `tamu1234`.

## Struktur aplikasi

```
app/
├── index.php            Beranda (pencarian + tipe kamar)
├── ketersediaan.php     Cek ketersediaan per tipe kamar
├── login.php, daftar.php, logout.php
├── config/koneksi.php   Koneksi MySQLi + session
├── includes/            header/footer, cek_login, fungsi bantu (ketersediaan, format, CSRF)
├── tamu/                reservasi (form), reservasi_saya, batal
├── admin/               dashboard, reservasi, checkin, checkout, tipe_kamar, kamar, tamu
├── assets/              css, js (validasi + interaksi), img
├── uploads/             foto tipe kamar
└── db_stayease.sql      skema 5 tabel (users, tipe_kamar, kamar, reservasi, reservasi_kamar) + data contoh
screenshots/app/         screenshot aplikasi (desktop dan HP)
```

## Keamanan yang diterapkan

- Password disimpan dengan `password_hash()` dan dicek dengan `password_verify()`.
- Semua query yang memakai input pengguna memakai prepared statement (MySQLi).
- Semua output di-escape dengan `htmlspecialchars()` untuk mencegah XSS.
- Setiap form POST memakai token CSRF.
- Halaman tamu dan admin dicek login dan perannya (`includes/cek_login.php`).
- Tamu hanya bisa membatalkan reservasinya sendiri.
- Reservasi dan check-in berjalan dalam transaksi dengan penguncian baris, supaya kamar terakhir tidak terpesan dua kali.
- Upload foto dicek isinya (JPG/PNG/WEBP, maks. 2 MB) dan disimpan dengan nama acak. Folder `uploads/`, `config/`, dan `includes/` dilindungi `.htaccess`.
- Validasi dilakukan dua kali: di browser (JavaScript/HTML5) dan di server (PHP).

## Screenshot

### Sisi tamu

| | |
|---|---|
| ![Beranda](screenshots/app/app-01-beranda.png) Beranda | ![Cek ketersediaan](screenshots/app/app-02-ketersediaan.png) Cek ketersediaan |
| ![Login dengan validasi](screenshots/app/app-03-login-validasi.png) Login dengan validasi | ![Daftar akun](screenshots/app/app-04-daftar.png) Daftar akun |
| ![Form reservasi](screenshots/app/app-05-form-reservasi.png) Form reservasi | ![Reservasi saya](screenshots/app/app-06-reservasi-saya.png) Reservasi saya |

### Sisi admin

| | |
|---|---|
| ![Dashboard admin](screenshots/app/app-07-admin-dashboard.png) Dashboard | ![Check-in](screenshots/app/app-08-admin-checkin.png) Check-in |
| ![Daftar reservasi](screenshots/app/app-09-admin-reservasi.png) Daftar reservasi | ![Tipe kamar](screenshots/app/app-10-admin-tipe-kamar.png) Tipe kamar |
| ![Form tipe kamar](screenshots/app/app-11-admin-tipe-modal.png) Form tipe kamar | ![Validasi form kamar](screenshots/app/app-12-admin-kamar-validasi.png) Validasi form kamar |
| ![Kamar](screenshots/app/app-13-admin-kamar.png) Kamar | ![Data tamu](screenshots/app/app-14-admin-tamu.png) Data tamu |