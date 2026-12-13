# Changelog Revisi QA - SponSort

Dokumen ini merangkum perubahan H01 hingga H08 berdasarkan catatan pengujian QA dan functional testing terhadap baseline `SPONSORT-submission.zip` (SHA-256 baseline sebelum revisi: `76078244dd0cc4b8562d50f6a48095c5ec707a477bbb1839a350e6f32b330ccf`) pada target XAMPP (PHP 8.2.12 + Apache 2.4.58 + MariaDB 10.4.32).

---

## H01 - Request Lifecycle (Profil & Notifikasi)

- **File diubah:** `includes/workspace_actions.php` (baru), `eo.php`, `company.php`, `views/shared/profile.php`, `views/shared/notifications.php`, `includes/helpers.php`
- **Akar masalah:** Handler POST `update_profile`, `update_preferences`, dan `mark_all_read` sebelumnya dijalankan di dalam file view setelah `header.php` dan `sidebar.php` mencetak HTML, sehingga `header('Location: ...')` gagal setelah output terkirim dan memicu blank page / warning `headers already sent`.
- **Perubahan perilaku:**
  - Memindahkan handler POST `profile` dan `notifications` ke `handle_shared_workspace_post()` di `includes/workspace_actions.php` yang dieksekusi oleh `eo.php` dan `company.php` sebelum HTML dirender.
  - Menggunakan status redirect `303 See Other` di `redirect_with_flash()`.
  - Validasi seluruh field profil (nama, industri/tipe aktif, kota, deskripsi, format URL website `http`/`https`, panjang karakter) dan preferensi (ID aktif + minimal 3 item utama & 2 item pendukung dalam transaksi); jika gagal, form merender kembali input sebelumnya dan error per field tanpa mengubah database.
  - Jika update database profil gagal setelah upload logo baru, hanya file baru tersebut yang dihapus (logo lama tetap dipertahankan).
- **Test terkait:** `T03`, `T13`, `T14`, `T15`, `T20`, `T25`, `T38`

## H02 - Event Form Recovery & Validasi Ketat

- **File diubah:** `eo.php`, `views/eo/events.php`, `includes/auth.php`, `includes/helpers.php`
- **Akar masalah:** `catch (Throwable $e)` pada `eo.php` me-redirect ke `eo.php?tab=events` sehingga parameter `new=1` atau `edit=ID` hilang dan seluruh input form tereset. Validasi angka sebelumnya juga diam-diam men-clamp nilai negatif ke `0` atau memotong string.
- **Perubahan perilaku:**
  - Validasi dilakukan sebelum upload file atau query SQL menggunakan `is_valid_calendar_date()`, `parse_strict_nonneg_int()` (menolak nilai negatif, desimal, non-angka, dan melebihi batas secara eksplisit), pengecekan enum `sponsorship_mode`, `event_status`, `sdg_goal`, serta pengecekan ID aktif `event_category` dan `target_audience`.
  - Ketika validasi atau upload cover gagal, controller mempertahankan tab `events` dengan `new=1` atau `edit=ID`, menjaga nilai `$old` dan `$errors` per field (termasuk grup kategori/audiens), tanpa menulis ke DB.
  - Menambahkan token submit sekali pakai (`form_token_field()` / `peek_form_token()` / `consume_form_token()`) untuk mencegah duplikasi record akibat klik ganda atau refresh, sambil tetap mengizinkan retry jika validasi gagal.
  - Menyembunyikan tombol hapus pada event yang memiliki proposal atau percakapan (`prop_count > 0 || conv_count > 0`).
- **Test terkait:** `T04`, `T05`, `T12`, `T16`, `T17`, `T18`, `T19`, `T30`, `T35`, `T40`, `T42`

## H03 - Upload Storage & Validasi PDF

- **File diubah:** `includes/helpers.php`, `eo.php`, `file.php`, `.htaccess`
- **Akar masalah:** Penyimpanan lokal belum memetakan seluruh kode error `UPLOAD_ERR_*` secara spesifik, belum memvalidasi isi struktur PDF selain header `%PDF-`, dan belum membersihkan file orphan jika transaksi SQL gagal setelah upload.
- **Perubahan perilaku:**
  - Menambahkan `map_upload_error_message()` untuk kode `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_FORM_SIZE`, `UPLOAD_ERR_PARTIAL`, `UPLOAD_ERR_NO_FILE`, `UPLOAD_ERR_NO_TMP_DIR`, `UPLOAD_ERR_CANT_WRITE`, dan `UPLOAD_ERR_EXTENSION` dengan pesan aman tanpa path internal.
  - Menambahkan `store_uploaded_local_file()` dengan pengecekan `is_dir`/`mkdir`, `is_writable`, `is_uploaded_file`, dan `move_uploaded_file`, serta logging teknis tersanitasi via `app_log_error()`.
  - Memperkuat `handle_pdf_upload()` untuk menolak file 0 byte, ekstensi/MIME non-PDF, serta PDF rusak/palsu yang tidak memiliki struktur `obj` + `/Type`/`/Root`/`xref` + `%%EOF`.
  - Membersihkan file PDF baru jika transaksi `INSERT proposal` + `notification` gagal (`delete_proposal_file()`), serta mempertahankan detail Company dan input form proposal saat gagal.
  - Menambahkan `.htaccess` root (`Options -Indexes`, `php_flag display_errors Off`) agar warning startup PHP pada request melebihi `post_max_size` tidak merusak header HTTP 413 / session.
- **Test terkait:** `T06`, `T08`, `T09`, `T21`, `T22`, `T23`, `T36`

## H04 - Validation & File Limits Konsisten

- **File diubah:** `assets/js/app.js`, `assets/css/style.css`, `views/shared/profile.php`, `views/eo/events.php`, `views/eo/discover.php`, `eo.php`, `company.php`, `admin.php`
- **Akar masalah:** Validasi client-side hanya aktif di cover event; logo dan proposal PDF belum memiliki umpan balik inline ukuran/format sebelum submit; POST melebihi `post_max_size` menyebabkan `$_POST` kosong dan salah dianggap error foto.
- **Perubahan perilaku:**
  - Menyatukan batas dari `includes/config.php` (`MAX_LOGO_BYTES` = 2 MB, `MAX_EVENT_COVER_BYTES` = 5 MB, `MAX_PDF_BYTES` = 5 MB) melalui atribut `data-max-bytes` pada input file.
  - Menambahkan `initFileValidation()` dan `validateWorkspaceForm()` di `assets/js/app.js` untuk memeriksa required fields, 0 byte, batas ukuran, MIME/ekstensi pada `change` dan `submit`, menampilkan nama/ukuran file (`.file-meta`), error inline (`.field-error` + `aria-invalid`), serta memfokuskan field error pertama.
  - Menambahkan `is_post_max_size_exceeded()` sebelum pemeriksaan CSRF/dispatch di `eo.php`, `company.php`, dan `admin.php` untuk mengembalikan HTTP `413` dan pesan kontekstual sesuai form.
- **Test terkait:** `T07`, `T19`, `T20`, `T24`, `T39`, `T41`

## H05 - Sponsorship Workflow & Concurrency

- **File diubah:** `eo.php`, `company.php`, `views/eo/discover.php`, `views/company/discover.php`, `views/company/proposals.php`
- **Akar masalah:** Form `send_proposal`, `im_interested`, dan `respond_proposal` membuang parameter detail target saat gagal, `respond_proposal` belum mengecek `affected_rows` saat update status `IN_REVIEW`, dan `decide_partner_logo` belum mengecek status `PENDING` sebelum update.
- **Perubahan perilaku:**
  - `send_proposal` mempertahankan route `eo.php?tab=discover&company_id=ID#kirimProposal` lengkap dengan `old` dan `errors` per field ketika gagal.
  - `im_interested` memvalidasi status Event `PUBLISHED` dan EO `VERIFIED`, membatasi panjang pesan 4000 karakter, mengunci cek duplikat `OPEN INTEREST` dengan `FOR UPDATE`, serta mempertahankan teks pesan saat gagal.
  - `respond_proposal` memvalidasi enum `ACCEPTED`/`REJECTED` secara eksplisit, memvalidasi `response_reason_id` aktif sesuai tipe, mewajibkan alasan + catatan (jika `requires_note = 1`) saat `REJECTED`, memeriksa `affected_rows === 1` pada `UPDATE ... WHERE status = "IN_REVIEW"` untuk mencegah keputusan ganda akibat race condition, dan membuka kembali modal terkait jika terjadi error input.
  - `decide_partner_logo` memvalidasi enum `APPROVED`/`DECLINED` dan status `PENDING` (`affected_rows === 1`).
- **Test terkait:** `T26`, `T31`, `T32`, `T33`, `T34`, `T39`

## H06 - Chat, Otorisasi & Metode Request

- **File diubah:** `api/action.php`, `views/shared/messages.php`, `assets/js/app.js`
- **Akar masalah:** `submitChatAjax` mengasumsikan semua respons error selalu JSON valid dan belum menampilkan error inline di area chat; `api/action.php` mencampur error bisnis dengan error tak terduga.
- **Perubahan perilaku:**
  - `api/action.php` mempertahankan pemisahan `fetch_messages` (GET) vs aksi mutasi (`POST` + CSRF, metode salah -> `405`, CSRF salah -> `403`, belum login -> `401`), dan memisahkan `RuntimeException` (400) dari error tak terduga (500 + `app_log_error()`).
  - `views/shared/messages.php` menambahkan elemen `#chatError` inline; `submitChatAjax` di `assets/js/app.js` mem-parsing respons secara aman (`parseJsonResponse`), menjaga teks input tetap utuh saat gagal, mencegah pengiriman ganda saat in-flight, dan menangani respons non-JSON/401.
- **Test terkait:** `T10`, `T11`, `T27`, `T36`

## H07 - Feedback, Logging, Draft & Sesi

- **File diubah:** `includes/header.php`, `includes/auth.php`, `includes/helpers.php`, `assets/js/app.js`, `assets/css/style.css`, `index.php`
- **Akar masalah:** Toast error otomatis menghilang setelah 5,5 detik, form tidak punya proteksi double-submit maupun pemulihan draft aman pada POST yang terbuang PHP, dan redirect sesi habis tidak memberi pesan ke pengguna.
- **Perubahan perilaku:**
  - Toast `.toast-danger` / `.toast-warn` (`role="alert"`) tidak lagi di-auto-hide; hanya `.toast-success` / `.toast-info` yang otomatis tertutup.
  - Menambahkan `initFormDraft()` dengan `sessionStorage` terikat `uid`, `formId`, dan URL path (mengecualikan `password`, `csrf_token`, `form_token`, dan input `file`), dibersihkan saat sukses lewat `data-clear-drafts` maupun klik logout.
  - Menambahkan loading guard pada form POST tervalidasi dan tombol `toggleSaveAjax`, serta pemulihan tombol pada event `pageshow`.
  - `require_login()` menambahkan pesan flash saat cookie sesi lama terdeteksi kedaluwarsa.
- **Test terkait:** `T03`, `T24`, `T37`, `T41`, `T42`

## H08 - Register, Login, Admin & Koneksi DB

- **File diubah:** `register.php`, `login.php`, `admin.php`, `includes/auth.php`
- **Akar masalah:** `register.php` mengizinkan lompat langkah via parameter GET `step=2`/`step=3`, belum mengecek keaktifan lookup ID atau validitas URL website pada langkah 2, dan membocorkan `$e->getMessage()` saat gagal di langkah 3. `admin.php` membocorkan pesan exception SQL mentah ke flash UI.
- **Perubahan perilaku:**
  - `register.php` memaksa urutan langkah 1 -> 2 -> 3, menolak role selain `EO`/`COMPANY`, memvalidasi lookup ID aktif dan URL website, menangani error SQL `1062` (email duplikat) tanpa membocorkan exception mentah, dan tidak pernah mengisi ulang field password.
  - `login.php` menggunakan redirect `303` dan menangkap error DB tak terduga dengan pesan aman + `app_log_error()`.
  - `admin.php` memvalidasi enum `VERIFIED`/`REJECTED`, batas `rejection_reason` 500 karakter, duplikasi master data (`1062`), pengecekan `affected_rows === 1` pada `toggle_lookup`, serta logging error aman via `app_log_error()`.
- **Test terkait:** `T28`, `T29`, `T37`, `T43`
