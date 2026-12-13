# SponSort: Platform Digital Pencarian dan Pengajuan Sponsorship

**Sort The SponSort and Make It Short.**
Aplikasi web dinamis berbasis **Native PHP (tanpa framework)** dan **MySQLi (MariaDB/MySQL)** untuk mempertemukan **Event Organizer (EO)** dan **Company / Brand Sponsor** secara terstruktur, transparan, dan terukur.

---

## 1. Kebutuhan Software & Ekstensi PHP

Aplikasi dirancang untuk berjalan langsung secara lokal menggunakan **XAMPP** tanpa `npm install`, Composer, atau Docker.

| Komponen | Keterangan |
|---|---|
| Environment | XAMPP (Apache + MariaDB/MySQL + phpMyAdmin) |
| PHP | PHP 8.2+ |
| Database | MariaDB 10.4+ / MySQL |
| Ekstensi PHP Wajib | `mysqli`, `mysqlnd`, `mbstring`, `openssl`, `fileinfo` |

---

## 2. Panduan Instalasi Lokal (XAMPP)

### A. Lokasi Folder Proyek
Ekstrak folder `SPONSORT/` ke dalam direktori `htdocs` XAMPP Anda:
- **Windows:** `C:\xampp\htdocs\SPONSORT\`
- **macOS:** `/Applications/XAMPP/xamppfiles/htdocs/SPONSORT/`

### B. Jalankan Server & Import Database
1. Buka **XAMPP Control Panel / XAMPP Manager**, lalu jalankan **Apache** dan **MySQL**.
2. Buka **phpMyAdmin** di browser (`http://localhost/phpmyadmin`).
3. Pilih menu **Import**, lalu pilih berkas:
   `database/sponsort_export.sql`
4. Klik **Import / Go** untuk membuat database `sponsort_db` beserta seluruh 24 tabel, 6 SQL views, kolom `cover_ref`, dan data contoh.

> **Peringatan Penting Database:**
> Jangan menjalankan `database/sponsort.sql` (berisi `DROP DATABASE`) atau `database/seed.php` (berisi `TRUNCATE TABLE`) pada database yang sudah memiliki data aktif karena keduanya akan menghapus seluruh data sebelumnya. Untuk evaluasi atau demo awal, cukup import `database/sponsort_export.sql`.

### C. Konfigurasi Lokal
1. Periksa berkas `includes/config.local.php`. Jika belum ada, salin dari `includes/config.local.example.php`:
   - `CHAT_ENC_KEY` sudah disesuaikan pada konfigurasi lokal demo agar pesan contoh di `database/sponsort_export.sql` dapat langsung dibaca. Untuk deployment non-lokal, ganti dengan kunci acak baru.
2. Periksa kredensial default XAMPP pada `includes/config.php` (atau override di `includes/config.local.php` jika port/password XAMPP Anda berbeda):
   - Host: `127.0.0.1`
   - Port: `3306`
   - Username: `root`
   - Password: *(kosong)*
   - Database: `sponsort_db`
3. Pastikan `assets/js/app.js` tersedia dan folder `assets/uploads/` memiliki izin tulis.

### D. Akses Aplikasi
Buka browser dan kunjungi:
- `http://localhost/SPONSORT/` (atau `http://localhost:<PORT>/SPONSORT/` jika Apache berjalan di port selain 80).

---

## 3. Panduan Deployment Cloud (Vercel + Cloud MySQL)

Aplikasi tetap memakai **Native PHP + MySQLi** (`vercel-php`) di Vercel dan dapat dihubungkan ke database Cloud MySQL 8.0 / MariaDB / TiDB Cloud / Aiven tanpa mengubah kode aplikasi:

1. **Siapkan Cloud MySQL & Import Skema:**
   - Buat database MySQL/MariaDB cloud (misalnya TiDB Cloud Starter atau Aiven for MySQL).
   - Import berkas `database/sponsort_export.sql` (**24 tabel, 34 foreign key, 6 SQL views, dan data contoh**). File ini sudah bersih dari `DEFINER` dan kompatibel dengan MySQL 8.0 / MariaDB / TiDB.
2. **Atur Environment Variables di Vercel Project Settings:**
   - `SPONSORT_DB_HOST`: hostname server Cloud MySQL
   - `SPONSORT_DB_PORT`: port MySQL (mis. `4000` untuk TiDB Cloud atau port layanan Aiven)
   - `SPONSORT_DB_USER`: username database
   - `SPONSORT_DB_PASS`: password database
   - `SPONSORT_DB_NAME`: nama database (mis. `sponsort_db`, `defaultdb`, atau `test`)
   - `SPONSORT_DB_SSL`: isi `1` untuk koneksi SSL/TLS
   - `SPONSORT_DB_SSL_CA`: *(opsional)* isi sertifikat CA PEM bila ingin verifikasi CA khusus
   - `SPONSORT_CHAT_KEY`: kunci enkripsi pesan AES-256-GCM *(sudah terpasang di Vercel)*
   - `BLOB_READ_WRITE_TOKEN`: token store privat Vercel Blob *(sudah terpasang di Vercel)*
3. **Redeploy di Vercel:**
   - Setelah seluruh variabel `SPONSORT_DB_*` disimpan untuk target Production (dan Preview bila perlu), jalankan **Redeploy** pada dashboard Vercel agar runtime PHP langsung terhubung ke Cloud MySQL.

---

## 4. Akun Demo & Pengujian

Seluruh akun demo di bawah ini tersedia setelah meng-import `database/sponsort_export.sql`, menggunakan password yang sama (`password123`), dan dapat langsung dicoba melalui tombol **atau coba akun demo** di halaman `login.php`:

| Peran | Organisasi / Brand | Email | Password | Status & Cakupan |
|---|---|---|---|---|
| **Event Organizer (EO)** | Northstar Collective | `eo@northstar.id` | `password123` | **VERIFIED** (Kelola event CRUD, cari Company, kirim proposal PDF, setujui Partner Kami, Discussion Room) |
| **Company / Sponsor** | Verdant Labs | `company@verdant.id` | `password123` | **VERIFIED** (Discovery event & skor rekomendasi, Save privat, I'm Interested, review/accept/reject proposal) |
| **Admin / Moderator** | Admin SponSort | `admin@sponsort.id` | `password123` | **VERIFIED** (Verifikasi akun PENDING, aktivasi/nonaktivasi akun, kelola master data & ringkasan tabel) |
| **Company (Pending)** | Soluna Foods | `company@solunafoods.id` | `password123` | **PENDING** (Menguji pembatasan fitur sebelum akun diverifikasi Admin) |

> Catatan: Akun demo dengan password bersama hanya ditujukan untuk pengujian dan demonstrasi lokal, bukan untuk deployment publik.

---

## 5. Fitur Utama & Kesesuaian Teknologi

### A. 6 Core Features + Admin
1. **Event Management (CRUD lengkap di `eo.php`):** Membuat (`INSERT`), membaca (`SELECT`), mengubah (`UPDATE`), mempublikasikan, dan menghapus (`DELETE`) event dengan pemeriksaan kepemilikan `eo_id`.
2. **Sponsorship Discovery (`eo.php`, `company.php`):** Pencarian Company dan Event lengkap dengan filter dan **Rule-Based Recommendation System** (`compute_event_match_score()` di `includes/helpers.php`, berbasis kecocokan lokasi, kategori event vs minat Company, serta kelengkapan target audiens; bukan AI/ML).
3. **Proposal Management (`eo.php`, `company.php`, `file.php`):** Unggah proposal PDF, pengajuan nominal, pelacakan lifecycle (`NEW` ke `IN_REVIEW` saat dibuka Company, lalu `ACCEPTED` atau `REJECTED` beserta alasan).
4. **Opportunity Shortlisting (`api/action.php`):** Simpan dan hapus Event atau Company secara privat tanpa memicu notifikasi ke pihak lain.
5. **Partnership Communication (`api/action.php`, `views/shared/messages.php`):** Tombol *I'm Interested*, Discussion Room per Event/Proposal, dan pengiriman pesan real-time polling.
6. **Partner Display Approval (`views/eo/partner_approvals.php`):** Persetujuan eksplisit EO sebelum nama atau identitas EO ditampilkan pada daftar Partner Kami milik Company.
7. **Admin & Moderator (`admin.php`, `views/admin/`):** Verifikasi akun baru, aktivasi/nonaktivasi user, dan pengelolaan master data lookup.

### B. Keamanan & Validasi
- **SQL Injection Prevention:** Seluruh query berparameter menggunakan MySQLi prepared statements (`db_query()`, `bind_param()`).
- **Password & Session Security:** `password_hash()` (bcrypt), `password_verify()`, `session_regenerate_id(true)`, cookie `HttpOnly` dan `SameSite=Lax`.
- **CSRF & XSS Protection:** Token CSRF pada seluruh form POST dan request POST `api/action.php`, serta output escaping `htmlspecialchars()` melalui helper `e()`.
- **Proteksi Proposal PDF Privat:** Akses langsung ke `assets/uploads/proposals/` diblokir via `.htaccess` dan `index.php` (HTTP 403), sehingga seluruh dokumen proposal hanya dapat dibuka lewat `file.php` setelah validasi kepemilikan EO, Company tujuan, atau Admin.
- **Enkripsi Pesan Server-Side (AES-256-GCM):** Isi pesan Discussion Room dienkripsi di server (`encrypt_chat_body()` / `decrypt_chat_body()`) dengan kunci terpisah di `includes/config.local.php`. Jika kunci tidak tersedia atau enkripsi gagal, sistem membatalkan penyimpanan tanpa fallback ke plaintext. (Enkripsi ini dilakukan di server, bukan *end-to-end encryption* di sisi klien, dan Admin dibatasi agar tidak dapat membaca isi percakapan.)

### C. Penyelarasan SDG (`sdg.php`)
- **SDG 8 (Decent Work and Economic Growth, Target 8.3):** Membuka akses pendanaan dan kemitraan yang lebih merata bagi penyelenggara event kreatif, komunitas, mahasiswa, dan UMKM tanpa bergantung semata pada relasi pribadi.
- **SDG 17 (Partnerships for the Goals, Target 17.17):** Mendorong kemitraan strategis antara EO dan perusahaan dengan proses pengajuan proposal serta komunikasi yang transparan.
- Halaman `sdg.php` juga menampilkan sebaran event terpublikasi per SDG (termasuk SDG 4, SDG 12, SDG 3, SDG 5) dan metrik **Total Nilai Proposal Disetujui** yang dihitung dari nominal pengajuan pada proposal berstatus `ACCEPTED`.

---

## 6. Struktur Folder

```text
SPONSORT/
├── index.php
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── eo.php
├── company.php
├── admin.php
├── file.php
├── sdg.php
├── report.php
├── README.md
├── vercel.json
├── .vercelignore
├── api/
│   ├── action.php
│   └── router.php
├── assets/
│   ├── asset-image/
│   ├── css/
│   ├── js/
│   │   └── app.js
│   └── uploads/
│       ├── event-covers/
│       ├── logos/
│       └── proposals/       (dilindungi .htaccess & index.php)
├── database/                (dilindungi .htaccess)
│   ├── sponsort_export.sql
│   ├── sponsort.sql
│   ├── seed.php
│   └── migrations/
├── docs/
│   ├── DESIGN.md
│   ├── PAGES.md
│   └── PRODUCT.md
├── includes/                (dilindungi .htaccess)
│   ├── config.php
│   ├── config.local.example.php
│   ├── config.local.php
│   ├── db.php
│   ├── auth.php
│   ├── helpers.php
│   ├── header.php
│   ├── footer.php
│   ├── sidebar.php
│   └── ui.php
└── views/
    ├── admin/
    ├── company/
    ├── eo/
    └── shared/
```
