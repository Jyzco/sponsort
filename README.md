# SponSort - Platform Pencarian dan Pengajuan Sponsorship

**Sort The SponSort and Make It Short.**

SponSort adalah aplikasi web berbasis database yang mempertemukan Event Organizer (EO) dengan Company sponsor. EO mempublikasikan Event dan mengirim proposal PDF, Company menelusuri Event yang sesuai dan meninjau proposal masuk, lalu keduanya berkomunikasi lewat ruang Diskusi.

Proyek ini dikembangkan untuk Final Project mata kuliah **Programming for Business (PFB)** menggunakan PHP 8.2+ native dan MySQLi dengan fokus SDG 8 (Decent Work and Economic Growth) serta SDG 17 (Partnerships for the Goals).

---

## SDG yang Didukung

- **SDG 8 (Target 8.3 & 8.6):** Membuka akses pendanaan sponsorship yang terstruktur bagi panitia mahasiswa, komunitas lokal, dan UMKM agar tidak bergantung pada koneksi pribadi.
- **SDG 17 (Target 17.17):** Mendukung kemitraan antara penyelenggara acara dan perusahaan lewat preferensi yang jelas, status proposal terbuka, dan persetujuan Partner Kami.

Halaman `sdg.php` menampilkan rekap dampak langsung dari data di basis data.

---

## Teknologi

- **Frontend:** HTML5, CSS3 (`assets/css/`), JavaScript vanilla (`assets/js/app.js`)
- **Backend:** PHP 8.2+ native tanpa framework
- **Database:** MySQL / MariaDB lewat ekstensi `mysqli` dengan prepared statements
- **Server Lokal:** XAMPP (Apache + MariaDB + phpMyAdmin)

Ekstensi PHP yang digunakan sudah tersedia di XAMPP bawaan: `mysqli`, `mysqlnd`, `mbstring`, `openssl` (enkripsi pesan AES-256-GCM), dan `fileinfo` (validasi unggahan).

---

## Fitur Utama

1. **Event Management (CRUD):** EO membuat, mengedit, mempublikasikan, menutup, atau menghapus Event beserta foto cover opsional (`eo.php`, `views/eo/events.php`).
2. **Sponsorship Discovery:** Pencarian dan filter dua arah antara Event dan Company dengan skor kecocokan berbasis aturan (`views/company/discover.php`, `views/eo/discover.php`).
3. **Proposal Management:** EO mengunggah proposal PDF dan nominal pengajuan; alur status `NEW` -> `IN_REVIEW` -> `ACCEPTED` / `REJECTED` beserta alasan penolakan (`eo.php`, `company.php`).
4. **Opportunity Shortlisting:** Simpan Event atau Company secara privat tanpa mengirim notifikasi ke pihak lain (`api/action.php`).
5. **Partnership Communication:** Tombol "I'm Interested" dan ruang Diskusi terenkripsi AES-256-GCM di sisi server (`company.php`, `api/action.php`, `views/shared/messages.php`).
6. **Partner Display Approval:** EO menyetujui atau menolak penampilan logonya pada bagian "Partner Kami" milik Company (`eo.php`, `views/eo/partner_approvals.php`).

Fitur pendukung: registrasi 3 langkah, verifikasi akun dan Master Data oleh Admin (`admin.php`), notifikasi, edit profil, laporan siap cetak (`report.php`), serta halaman Dampak SDG (`sdg.php`).

---

## Cara Menjalankan dengan XAMPP

1. **Ekstrak ke `htdocs`:**
   Salin folder proyek ke direktori `htdocs` XAMPP dengan nama `SPONSORT`:
   - Windows: `C:\xampp\htdocs\SPONSORT\`
   - macOS: `/Applications/XAMPP/xamppfiles/htdocs/SPONSORT/`
2. **Jalankan Apache & MySQL:**
   Buka XAMPP Control Panel lalu klik **Start** pada **Apache** dan **MySQL**.
3. **Impor Database:**
   - Buka `http://localhost/phpmyadmin`.
   - Pilih tab **Import**, pilih file `database/sponsort_export.sql`, lalu jalankan impor (script otomatis membuat database `sponsort_db` lengkap dengan 24 tabel, 6 view, dan data contoh).
   - Catatan: kredensial default di `includes/config.php` memakai `host=127.0.0.1`, `port=3306`, `user=root`, `password=''`, `db=sponsort_db`. Jika berbeda, buat/ubah di `includes/config.local.php`.
4. **Buka Aplikasi:**
   Akses `http://localhost/SPONSORT/` dari browser.
5. **Konfigurasi PHP & Izin Folder XAMPP:**
   - Pastikan di `php.ini` XAMPP nilai `file_uploads = On`, `upload_max_filesize` minimal `10M` (bawaan XAMPP `40M`), dan `post_max_size` minimal `16M` (bawaan XAMPP `40M`). Aplikasi membatasi logo maksimal 2 MB, foto Event maksimal 5 MB, dan proposal PDF maksimal 5 MB.
   - Pastikan folder `assets/uploads/proposals/`, `assets/uploads/logos/`, dan `assets/uploads/event-covers/` dapat ditulis oleh Apache/PHP.
   - Kunci enkripsi pesan demo lokal sudah tersedia di `includes/config.local.php` (jangan ubah nilainya jika ingin tetap membaca data chat contoh; lihat `includes/config.local.example.php` untuk deployment baru).
6. **Reset Ulang Data Contoh (Opsional via CLI):**
   ```bash
   php database/seed.php
   ```

---

## Akun Demo Siap Login

Seluruh akun contoh menggunakan password **`password123`** (atau klik tombol Login Cepat pada halaman `login.php`):

| Peran | Organisasi | Email | Status |
|---|---|---|---|
| Event Organizer | Northstar Collective | `eo@northstar.id` | `VERIFIED` |
| Company Sponsor | Verdant Labs | `company@verdant.id` | `VERIFIED` |
| Admin / Moderator | Tim Verifikasi SponSort | `admin@sponsort.id` | `VERIFIED` |
| Company (Pending) | Soluna Foods | `company@solunafoods.id` | `PENDING` (Explore Mode) |

---

## Struktur Folder

```text
SPONSORT/
├── index.php                  # Landing page publik (statistik & event aktif dari DB)
├── login.php, register.php    # Autentikasi & registrasi 3 langkah
├── logout.php, dashboard.php  # Keluar sesi & pengalih workspace per peran
├── eo.php, company.php        # Controller workspace EO & Company
├── admin.php                  # Controller workspace Admin (verifikasi & master data)
├── file.php                   # Pengiriman file terotorisasi (logo, cover, proposal PDF)
├── report.php, sdg.php        # Laporan siap cetak & halaman Dampak SDG
├── api/action.php             # Endpoint AJAX (bookmark privat, diskusi, notifikasi)
├── includes/                  # Config, koneksi MySQLi, sesi & CSRF, helper, UI & layout
├── views/                     # Tampilan per peran (admin/, company/, eo/, shared/)
├── assets/                    # CSS, JS, asset gambar, dan folder uploads terproteksi
├── database/                  # Skema SQL, ekspor siap impor, migrasi, & seeder CLI
└── docs/                      # Dokumentasi proyek & Panduan Backend SponSort.docx
```

---

## Catatan Keamanan

- **SQL Injection:** Seluruh query memakai prepared statements (`mysqli::prepare` + `bind_param`), dan nama tabel Master Data di `admin.php` dibatasi allowlist.
- **XSS & CSRF:** Output HTML di-escape lewat `e()`, seluruh aksi ubah data wajib metode `POST` dan token CSRF (`require_csrf()` / `verify_csrf()`).
- **Akses File Privat:** Folder `assets/uploads/` diblokir lewat `.htaccess`; proposal PDF hanya dikirim oleh `file.php` setelah validasi kepemilikan EO, Company tujuan, atau Admin.
- **Privasi Diskusi:** Isi pesan dienkripsi AES-256-GCM sebelum masuk database (`CHAT_ENC_KEY` di `includes/config.local.php`), dan Admin ditolak membaca ruang Diskusi.
