# Hasil Pengujian QA (T01 - T44) - SponSort

## Metadata Lingkungan Pengujian

- **Baseline ZIP sebelum revisi:** `SPONSORT-submission.zip` (SHA-256: `76078244dd0cc4b8562d50f6a48095c5ec707a477bbb1839a350e6f32b330ccf`, 1.057.347 bytes)
- **Web Server:** Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12 (`http://127.0.0.1/SPONSORT_QA/`)
- **PHP CLI:** PHP 8.2.12 (ZTS Visual C++ 2019 x64) (`C:\xampp\php\php.exe`)
- **DBMS:** 10.4.32-MariaDB (`C:\xampp\mysql\bin\mysql.exe`)
- **Konfigurasi `php.ini` (`C:\xampp\php\php.ini`):** `file_uploads=On`, `upload_max_filesize=40M`, `post_max_size=40M`, `upload_tmp_dir="C:\xampp\tmp"`, `output_buffering=4096`, `open_basedir` tidak diset; root `.htaccess` mengatur `php_flag display_errors Off` dan `php_flag log_errors On` untuk Apache.
- **Ekstensi PHP aktif:** `mysqli`, `fileinfo`, `mbstring`, `openssl` (seluruhnya aktif).
- **Konfigurasi kunci demo:** `includes/config.local.php` (`CHAT_ENC_KEY` aktif untuk mendekripsi data demo; nilai secret tidak dicetak di laporan ini).
- **Browser QA (T41):** Built-in Chromium webview pada viewport `375x812`, `768x1024`, dan `1440x900`.

---

## Ringkasan Status

- **PASS:** 43/44 (`T01`, `T03` - `T44`)
- **BLOCKED:** 1/44 (`T02` - `node` CLI tidak terpasang di mesin host; dilengkapi verifikasi console browser pada `T41`)
- **FAIL:** 0/44

---

## Level 1 - Component Tests (T01 - T12)

| ID | Target | Hasil | Bukti Aktual |
|---|---|---|---|
| `T01` | Lint seluruh PHP | **PASS** | `php -l` pada seluruh 44 file PHP di sandbox: 0 syntax error. |
| `T02` | `node --check assets/js/app.js` | **BLOCKED** | Binary `node` tidak ditemukan di `PATH`, `Program Files`, `AppData\Local\Programs\nodejs`, `AppData\Roaming\nvm`, maupun `C:\laragon\bin\nodejs`. Dieksekusi alternatif verifikasi runtime JS via console browser pada `T41` (0 error). |
| `T03` | Redirect H01 (303 tanpa output) | **PASS** | `POST /eo.php?tab=notifications` (`mark_all_read`) mengembalikan HTTP `303` dengan `Location: eo.php?tab=notifications`, 0 warning PHP. |
| `T04` | Validasi form H02 | **PASS** | Submit form Event kosong/tanggal `2027-02-30`/mode invalid/tanpa kategori kembali HTTP `200`, pesan error tampil per field & grup, tabel `event` tetap 6 baris. |
| `T05` | Validasi angka ketat | **PASS** | `funding_target=-500` dan `estimated_attendees=abc` ditolak eksplisit per field tanpa silent clamp; 0 write ke DB. |
| `T06` | Validasi PDF H03 | **PASS** | File 0 byte, teks palsu `.pdf`, dan file `%PDF-1.4` rusak tanpa struktur/`%%EOF` ditolak dengan pesan aman. |
| `T07` | Batas ukuran H04 | **PASS** | Upload HTTP multipart PDF tepat `5 * 1024 * 1024` bytes diterima Apache; PDF `5 MiB + 1 byte`, logo `2 MiB + 1 byte`, dan cover `5 MiB + 1 byte` ditolak. |
| `T08` | Pemetaan `UPLOAD_ERR_*` | **PASS** | Kode `1, 3, 6, 7, 8` dipetakan ke pesan Indonesia tanpa membocorkan path internal. |
| `T09` | Storage error terkontrol | **PASS** | Simulasi direktori tujuan terblokir memicu `RuntimeException('PDF belum dapat disimpan.')` tanpa crash. |
| `T10` | Enkripsi H06 | **PASS** | Round-trip `encrypt_chat_body` -> `decrypt_chat_body` valid (`enc:v1:...`), dekripsi ID conversation salah mengembalikan `[Gagal mendekripsi pesan]`, dan 8/8 pesan seed di DB berhasil didekripsi. |
| `T11` | Guard method & CSRF | **PASS** | `GET /api/action.php?action=mark_notifications_read` -> HTTP `405`; `POST /api/action.php` tanpa CSRF -> HTTP `403`. |
| `T12` | Recovery old input & XSS | **PASS** | Input sebelumnya (`Semarang`, `<script>alert("x")</script>`) pulih ter-escape (`&lt;script&gt;...`) tanpa eksekusi skrip. |

---

## Level 2 - Integration Tests (T13 - T27)

| ID | Skenario | Hasil | Bukti Aktual |
|---|---|---|---|
| `T13` | Update profil EO | **PASS** | `Northstar Collective` -> `BINUS University QA`; HTTP 200 tanpa blank page; `event_organizer.name` berubah di DB dengan `user_id` tetap `2`. |
| `T14` | Update profil Company | **PASS** | `Verdant Labs` -> `Verdant Labs QA`; HTTP 200 tanpa blank page; `company.name` berubah di DB dengan `user_id` tetap `5`. |
| `T15` | Update preferensi & rollback | **PASS** | Pilihan < 3 ditolak sambil mempertahankan 4 baris lama di `eo_event_category`; pilihan 3+2 tersimpan sukses. |
| `T16` | Create Event + relasi | **PASS** | `PFB QA Innovation Summit` tersimpan (`event_id=7`) dengan 2 baris `event_event_category` dan 2 baris `event_target_audience`. |
| `T17` | Edit Event | **PASS** | `event_id=7` diperbarui ke `75000000` & `750` peserta dengan ID tetap `7` dan 1 kategori. |
| `T18` | Upload cover valid | **PASS** | PNG valid tersimpan (`event-...png`), `cover_ref` diperbarui, `file.php?type=event_cover` mengembalikan HTTP `200` `image/png`. |
| `T19` | Cover gagal | **PASS** | Upload file rusak saat edit Event mempertahankan `cover_ref` lama di DB dan memulihkan teks input form yang gagal. |
| `T20` | Logo gagal | **PASS** | Upload logo rusak mempertahankan `logo_ref` lama di DB dan memulihkan isian form profil. |
| `T21` | Proposal PDF valid | **PASS** | `proposal_id=7` (`NEW`) + notifikasi tercatat; `file.php?type=proposal&id=7` -> HTTP `200` (`%PDF-`); akses langsung `/assets/uploads/proposals/...` ditolak `.htaccess` (`403`). |
| `T22` | Folder PDF read-only | **PASS** | Penulisan ke `assets/uploads/proposals` ditolak OS (`icacls` sementara); 0 baris proposal baru, halaman detail Company tetap utuh beserta pesan pengantar. |
| `T23` | SQL gagal pasca upload | **PASS** | Trigger simulasi error SQL saat `INSERT proposal` memicu rollback DB dan menghapus file PDF orphan (jumlah file di folder `proposals/` kembali sama). |
| `T24` | Request > `post_max_size` | **PASS** | POST 41 MB (`> 40M` `php.ini`) mengembalikan HTTP `413` dengan pesan kontekstual tanpa crash atau `headers already sent`. |
| `T25` | `mark_all_read` terisolasi | **PASS** | Notifikasi unread EO (`user_id=2`) menjadi `0`, notifikasi unread Company (`user_id=5`) tetap `2`, halaman tidak blank. |
| `T26` | Race condition proposal | **PASS** | 2 request `respond_proposal` paralel pada `proposal_id=7` menghasilkan tepat 1 `partner_display_approval` dan tepat 2 notifikasi (tanpa duplikasi). |
| `T27` | Chat terenkripsi | **PASS** | `send_message` menyimpan ciphertext `enc:v1:...` di tabel `message`; `fetch_messages` mendekripsi teks asli untuk peserta sah. |

---

## Level 3 - System Tests (T28 - T37)

| ID | Alur | Hasil | Bukti Aktual |
|---|---|---|---|
| `T28` | Autentikasi | **PASS** | Login EO, Company, Admin berhasil; password salah ditolak; `logout.php` mengakhiri sesi. |
| `T29` | Registrasi & verifikasi | **PASS** | Registrasi 3 langkah membuat `user_id=9` (`PENDING`), email duplikat ditolak, Admin mengubah status ke `VERIFIED`. |
| `T30` | Event CRUD | **PASS** | Event dummy dibuat EO, terbaca di `company.php?tab=discover`, dan dihapus bersih (`0` sisa). |
| `T31` | Discovery & bookmark privat | **PASS** | Filter kota bekerja, kata kunci kosong menampilkan empty state, save/unsave privat menambah 0 notifikasi ke EO. |
| `T32` | Flow EO Accept | **PASS** | `NEW` -> `IN_REVIEW` -> `ACCEPTED`, `partner_display_approval` disetujui EO (`APPROVED`), conversation tetap `OPEN`. |
| `T33` | Flow EO Reject | **PASS** | Reject tanpa alasan & alasan `Other` (`reason_id=10`) tanpa catatan ditolak; reject valid (`reason_id=6`) menutup conversation (`CLOSED`). |
| `T34` | Flow Company Interest | **PASS** | `im_interested` membuka `conversation` (`INTEREST`, `OPEN`) dan EO dapat membalas pesan di ruang tersebut. |
| `T35` | Protected delete | **PASS** | Penghapusan `event_id=1` yang sudah memiliki proposal/percakapan ditolak (`tidak dapat dihapus`). |
| `T36` | Isolasi otorisasi | **PASS** | Company lain (`solunafoods.id`) ditolak `403` saat membuka `proposal&id=1` dan `ok:false` pada `fetch_messages`; Admin ditolak membaca chat (`ok:false`); URL langsung PDF ditolak `403`. |
| `T37` | Pemulihan kegagalan | **PASS** | DB offline mengembalikan HTTP `503` (HTML & JSON); sesi kedaluwarsa mengarahkan `303` ke `login.php`. |

---

## Level 4 - Acceptance, Regression & Delivery (T38 - T44)

| ID | Uji | Hasil | Bukti Aktual |
|---|---|---|---|
| `T38` | UX simpan profil | **PASS** | Tidak blank, feedback sukses tampil, data baru langsung muncul di profil. |
| `T39` | UX gagal upload PDF + retry | **PASS** | Upload `.txt` ditolak di form detail Company dengan nominal `42000000` dan pesan pengantar tetap utuh; retry PDF valid berhasil terkirim. |
| `T40` | UX gagal Create Event + recovery | **PASS** | Submit tanpa kategori memulihkan seluruh input teks; melengkapi kategori & retry berhasil membuat 1 Event. |
| `T41` | Responsif & keyboard (`375/768/1440px`) | **PASS** | Diuji via browser Chromium pada `eo.php?tab=events&new=1`, `eo.php?tab=discover&company_id=5#kirimProposal`, dan `eo.php?tab=profile`: 0 overflow horizontal di `375px`, `768px`, `1440px`; error inline & fokus ring terlihat (termasuk `.chip-check`); Escape menutup menu akun; 0 JS console errors. |
| `T42` | Double submit / idempotency | **PASS** | Submit ulang menggunakan `form_token` yang sama hanya menghasilkan 1 Event (`COUNT=1`). |
| `T43` | Regresi seluruh modul | **PASS** | Seluruh tab EO (9 tab), Company (7 tab), dan Admin (4 tab) merespons HTTP `200` dengan 0 error/warning PHP. |
| `T44` | Clean installation dari ZIP | **PASS** | Ekstrak `SPONSORT-submission.zip` ke folder bersih, impor `database/sponsort_export.sql` (exit 0), smoke flow Apache: `index.php=200`, `file.php?type=sample_pdf=200` (`%PDF-`), login EO `Northstar Collective=200`, `sdg.php=200`. |

---

## Catatan Keterbatasan & Log Apache

- **Keterbatasan `T02`:** Lingkungan host pengujian tidak memiliki binary `node` sehingga pemeriksaan sintaks JS via CLI berstatus `BLOCKED`. Sebagai mitigasi, seluruh file JS (`assets/js/app.js`) dijalankan dan dipantau melalui Chromium browser console selama `T41` dengan hasil `0 ConsoleErrors`.
- **Log Apache selama eksekusi (`C:\xampp\apache\logs\error.log`):**
  - Terkonfirmasi blokir `AH01630: client denied by server configuration` untuk akses langsung PDF (`T21`, `T36`).
  - Terkonfirmasi log internal tersanitasi `[SponSort][req_...][upload]` (`T22`), `[SponSort][req_...][db]` (`T23`), dan `[SponSort DB]` (`T37`) tanpa membocorkan password, `CHAT_ENC_KEY`, token CSRF, atau raw exception ke UI.
