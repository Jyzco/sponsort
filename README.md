# SponSort — Platform Digital Pencarian dan Pengajuan Sponsorship

**Sort The SponSort and Make It Short.**  
Platform B2B berbasis **PHP Native (tanpa framework)** dan **MySQLi (MariaDB/MySQL)** yang mempertemukan **Event Organizer (EO)** dan **Perusahaan / Brand Sponsor** secara terstruktur, transparan, dan aman.

---

## Akun Demo Siap Login

Seluruh akun demo menggunakan kata sandi **`password123`** (di-hash dengan `PASSWORD_BCRYPT`), dan dapat diakses langsung lewat tombol **Login Cepat** di halaman `login.php`:

| Peran | Organisasi / Brand | Email | Password | Status & Deskripsi |
|---|---|---|---|---|
| **Event Organizer (EO)** | Northstar Collective (Jakarta) | `eo@northstar.id` | `password123` | **VERIFIED** — Kelola event, cari Company, kirim proposal PDF, setujui izin Partner Kami, buka Discussion Room. |
| **Perusahaan / Sponsor** | Verdant Labs (Jakarta) | `company@verdant.id` | `password123` | **VERIFIED** — Lihat rekomendasi event, Save privat, I'm Interested, tinjau proposal (`NEW` → `IN_REVIEW`), Accept/Reject, Partner Kami. |
| **Admin / Moderator** | Tim Verifikasi SponSort | `admin@sponsort.id` | `password123` | **VERIFIED** — Verifikasi akun `PENDING`, kelola 6 tabel lookup master data, monitor 24 tabel & 6 SQL views. |
| **Perusahaan (Pending)** | Soluna Foods (Surabaya) | `company@solunafoods.id` | `password123` | **PENDING** — Untuk menguji Explore Mode sebelum akun disetujui Admin. |

---

## Fitur Utama & Kesesuaian Requirement

### 1. Kesesuaian Requirement Final Project (PPT)
- **Backend & Database:** Pure PHP 8.2+ (tanpa framework) + **MySQLi** dengan prepared statements (`includes/db.php`).
- **Frontend:** HTML5, CSS3 (`assets/css/style.css`), Vanilla JS (`assets/js/app.js`).
- **Struktur Folder Jelas:**
  - `assets/` (`css/`, `js/`, `uploads/proposals/`, `uploads/logos/`)
  - `includes/` (`config.php`, `db.php`, `auth.php`, `helpers.php`, `header.php`, `sidebar.php`, `footer.php`)
  - `views/` (`eo/`, `company/`, `admin/`, `shared/`)
  - `api/` (`action.php`)
  - `database/` (`sponsort.sql`, `seed.php`)
- **Keamanan:** `password_hash()` bcrypt, CSRF token pada semua form & AJAX, XSS escaping `htmlspecialchars()`, otorisasi akses PDF (`file.php`), dan enkripsi **AES-256-GCM** pada isi pesan Discussion Room (`Admin` tidak dapat membaca isi chat).
- **SDG Alignment (`sdg.php`):**
  - **SDG 8 (Decent Work and Economic Growth):** Membuka akses pendanaan yang adil bagi event komunitas, UMKM, dan job expo kampus tanpa ketergantungan relasi pribadi.
  - **SDG 17 (Partnerships for the Goals):** Menjembatani kemitraan terstruktur antara EO dan korporasi/CSR.
  - Dukungan tagging **SDG 4, SDG 12, SDG 3, SDG 5** pada setiap Event.

### 2. Kesesuaian Data Management (`Physical Design – Sponsort.docx`)
- **24 Base Relations (`database/sponsort.sql`):**
  - **Akun & Profil (3):** `user_account`, `event_organizer`, `company` (super/subtype dengan composite FK `(user_id, role)`).
  - **Preferensi Junction (4):** `company_interest`, `company_objective`, `eo_event_category`, `eo_target_audience` (validasi ≥3 & ≥2 saat onboarding/update).
  - **Event (3):** `event` (`ck_event_dates`: `end_date >= start_date`, mode `SINGLE` / `AGGREGATE`), `event_event_category`, `event_target_audience`.
  - **Interaksi (7):** `saved_event`, `saved_company`, `proposal` (guard lifecycle `NEW` → `IN_REVIEW` → `ACCEPTED` / `REJECTED`), `conversation` (partial-unique open interest via `open_interest_key`), `message` (AES-256-GCM), `partner_display_approval`, `notification` (XOR arc constraint `conversation_id` vs `proposal_id`).
  - **Referensi Lookup (7):** `industry`, `organization_type`, `sponsorship_interest`, `sponsorship_objective`, `event_category`, `target_audience`, `response_reason`.
- **6 SQL Views:** `v_event_discovery`, `v_company_discovery`, `v_eo_public_profile`, `v_company_partner_kami`, `v_proposal_summary`, `v_reminder_candidates`.

---

## Cara Menjalankan Lokal

1. Pastikan **MariaDB / MySQL** berjalan pada `127.0.0.1:3306` (default XAMPP user `root`, password kosong).
2. Import skema dan seed awal:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -P 3306 -u root < database/sponsort.sql
   php database/seed.php
   ```
3. Jalankan PHP Built-in Server:
   ```bash
   php -S 127.0.0.1:8080
   ```
4. Buka `http://127.0.0.1:8080` di browser.
