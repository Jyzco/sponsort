# SponSort - Platform Sponsorship Terpadu Indonesia

SponSort adalah platform kolaborasi sponsorship B2B yang menyatukan **Event Organizer**, **Company / Brand**, dan **Admin Verifikasi** dalam satu alur kerja terstruktur: mulai dari pendaftaran & verifikasi akun OTP, discovery peluang, pengiriman proposal PDF, percakapan kontekstual, **Kontrak Digital MoU (E-Sign)**, **Rekening Escrow Bertahap (30% / 50% / 20%)**, hingga **Rating & Ulasan Dua Arah**.

Seluruh aplikasi berjalan langsung di browser tanpa backend PHP terpisah (`localStorage` + `IndexedDB` untuk PDF proposal hingga 5 MB + `BroadcastChannel` sinkronisasi real-time lintas tab), sehingga siap dideploy instan sebagai static site di **Vercel** maupun dijalankan lokal.

---

## Cara Menjalankan Secara Lokal

### 1. Sekali Klik (Windows)
Klik ganda **`run.bat`**, atau jalankan di terminal:

```cmd
run.bat
```

### 2. Via Node / Python
```powershell
npx serve -l 8000 .
# atau
python -m http.server 8000
```
Kemudian buka **`http://localhost:8000`** di browser.

---

## Akun Demo & Akses Cepat

Pada halaman **`login.html`**, tersedia tombol **Akses Cepat Demo** satu klik (atau login manual dengan password **`password123`**):

1. **Event Organizer (`eo@northstar.id`)** - *Northstar Collective*
   - Kelola event (`Draft`, `Published`, `Closed`), cari Company, unggah proposal PDF nyata (maks. 5 MB), setujui izin logo **Partner Kami**, tandatangani kontrak MoU, unggah bukti/LPJ milestone, dan beri ulasan ke Company.
2. **Company / Brand (`company@verdant.id`)** - *Verdant Labs*
   - Lihat **Recommended Events** berbasis 4 preferensi brand, jelajahi event, simpan event privat (`Saved`), kirim pesan `I'm Interested`, tinjau PDF proposal (`NEW -> IN_REVIEW`), terima/tolak proposal, danai escrow, verifikasi & cairkan dana milestone, serta beri ulasan ke EO.
3. **Admin Verifikasi (`admin@sponsort.id`)** - *Tim Verifikasi SponSort*
   - Tinjau akun `PENDING` (seperti *Soluna Foods* atau pendaftar baru dari `register.html`), setujui/tolak verifikasi, serta pantau ringkasan seluruh Event, Proposal PDF, dan Kontrak & Escrow.

---

## Struktur Proyek Terpadu

| Berkas | Fungsi |
|---|---|
| `index.html` | Landing page Cosmic Blue (hero orbital, marquee, counter statistik, EO/Brand split, cara kerja, testimoni, modal info footer). |
| `login.html` | Halaman masuk multi-peran dengan hash SHA-256 dan 3 tombol Akses Cepat Demo. |
| `register.html` | Pendaftaran akun baru 3 tahap (Pemilihan Role, Verifikasi OTP 6 digit simulasi, Status Pending Review Admin). |
| `eo.html` | Workspace Event Organizer (Discover Companies, My Events, Proposals, Contracts & Escrow, Messages, Reviews, Saved, Profile, Settings). |
| `company.html` | Workspace Company (Dashboard & Recommended Events, Discover Events, Saved, Proposals, Contracts & Escrow, Messages, Reviews, Profile & Partner Kami, Settings). |
| `admin-verification.html` | Panel Admin Trust & Safety (Verifikasi akun EO/Company dan Ringkasan Platform). |
| `dashboard.html`, `switch_role.html`, `logout.html` | Pengarah rute workspace, pergantian cepat akun demo, dan logout sesi. |
| `assets/js/sponsort-store.js` | Store terpadu (`localStorage` + `IndexedDB` PDF + `BroadcastChannel` sync + generator contoh PDF). |
| `assets/js/sponsort-app.js` | Aplikasi klien penuh untuk workspace EO & Company. |
| `assets/js/sponsort-admin.js` | Aplikasi klien penuh untuk Panel Verifikasi & Ringkasan Platform Admin. |
| `assets/css/sponsort-app.css` | Stylesheet terpadu untuk portal auth, workspace EO/Company, panel Admin, dan animasi UI. |
| `vercel.json` | Konfigurasi deployment Vercel (`cleanUrls: true`, `trailingSlash: false`). |
