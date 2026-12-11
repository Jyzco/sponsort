# PRODUCT.md — Sponsort

Ringkasan PRD v1.0 untuk pekerjaan UI. Kalau ada perbedaan, PRD yang berlaku.
Hal yang **tidak** ada di PRD ditandai **[ASUMSI]**.

## Apa itu Sponsort

Platform yang mempertemukan Event Organizer (EO) dan Company/brand untuk peluang sponsorship.
Cakupannya: menemukan, menunjukkan minat, mengirim proposal, berdiskusi, dan memberi respons.
Kesepakatan, kontrak, dan pembayaran terjadi di luar Sponsort.

## Role

| Role | Tujuan | Aksi utama |
|---|---|---|
| **EO** | Menemukan sponsor yang cocok untuk event-nya | Buat Event, cari Company, simpan Company, kirim proposal, chat, setujui logo |
| **Company** | Menemukan event yang cocok dengan targetnya | Cari Event, simpan Event, I'm Interested, tinjau proposal, Accept/Reject, chat |
| **Admin** | Verifikasi akun dan kelola data | Tidak bisa membaca isi chat. Kewenangan detail belum final di PRD |

Satu akun punya satu role, dipilih saat registrasi.

## Alur utama

**Company → Event**
1. Cari/filter Event, lalu buka detailnya.
2. Simpan Event (privat), atau klik **I'm Interested**.
3. Chat terbuka dengan template pesan yang bisa diedit.
4. Company mengirim pesan. Baru pada saat ini EO menerima notifikasi.

**EO → Company**
1. Cari/filter Company, lalu buka profilnya.
2. Simpan Company (privat), atau pilih Event dan unggah proposal.
3. Proposal berstatus `NEW` dan Company menerima notifikasi.
4. Company membuka proposal, status otomatis menjadi `IN_REVIEW`.
5. Company memilih Accept atau Reject.

**Setelah Accept:** chat tetap terbuka, dan EO menerima request untuk menampilkan logonya di Partner Kami milik Company.

**Setelah Reject:** chat proposal ditutup. Company boleh memulai percakapan baru lewat I'm Interested.

## Status proposal

| Status | Label UI | Pemicu | Chat |
|---|---|---|---|
| `NEW` | Baru | EO mengirim proposal | Belum ada |
| `IN_REVIEW` | Ditinjau | Company membuka proposal (otomatis) | Terbuka |
| `ACCEPTED` | Diterima | Company Accept, alasan opsional | Tetap terbuka |
| `REJECTED` | Ditolak | Company Reject, alasan wajib | Ditutup |

Tidak ada tombol tarik/batalkan proposal di MVP.

**Alasan Accept:** Relevan dengan CSR · Target audiens cocok · Benefit sponsorship sesuai · Selaras dengan tujuan · Lainnya

**Alasan Reject:** Dana terlalu tinggi · Benefit sponsorship tidak sesuai · Event tidak relevan · Waktu tidak sesuai · Lainnya

## Aturan yang harus terlihat di UI

- Simpan Event/Company bersifat privat. Pihak lain tidak mendapat notifikasi (BR-05, BR-06).
- I'm Interested tidak butuh persetujuan EO (BR-07).
- Interest yang sama tidak boleh dobel. Kalau percakapan sudah ada, tombol berubah menjadi **Buka Percakapan**.
- Setiap proposal terkait tepat satu Event (BR-08).
- Proposal berupa file yang diunggah EO. Sponsort tidak membuatkan proposal.
- EO melihat apakah proposal sudah dibuka Company.
- Proposal yang lama di `IN_REVIEW` (±30 hari) menampilkan pengingat informatif.
- Accept **bukan** kontrak, pembayaran, atau bukti sponsorship. Tulis ini di modal Accept dan di proposal yang diterima (BR-14).
- Logo EO baru tampil di Partner Kami setelah EO menyetujui (BR-15).
- Lokasi hanya kota/wilayah, tanpa alamat lengkap (BR-16).
- Company memilih minimal 3 sponsorship interest dan 2 objective (BR-17, BR-18).
- EO memilih minimal 3 kategori event dan 2 target audiens (BR-19, BR-20).
- Onboarding bertahap, maksimal 5 langkah.
- Discussion Room menampilkan keterangan bahwa pesan terenkripsi end-to-end.

## Jangan didesain (di luar scope)

Pembayaran, invoice, escrow, kontrak, ticketing, pelacakan benefit, bukti penyelesaian sponsorship, analytics lanjutan.

Fitur masa depan yang juga belum perlu: halaman premium/harga, badge verifikasi, rekomendasi AI, saved search, aplikasi native.

## Data pilihan

PRD belum menetapkan isi daftar ini. Nilainya diambil dari `database/sponsort.sql` di aplikasi PHP, kecuali yang ditandai **[ASUMSI]**.

- **Kategori event:** Seminar, Workshop, Competition, Community Event, Festival, Exhibition, Sports Event, Concert & Art
- **Target audiens:** Mahasiswa, Profesional Muda, Komunitas, Masyarakat Umum, Pelajar SMA/SMK, UMKM & Startup Founder
- **Sponsorship interest:** Seminar & Conference, Workshop & Bootcamp, Community Event, Competition & Hackathon, Festival & Exhibition, Sustainability & CSR Summit, Sports & Wellness, Campus Activation
- **Objective:** Brand Awareness, CSR / TJSL Impact, Community Engagement, Product Sampling & Activation, Lead Generation, Talent Acquisition & Employer Branding
- **Industri Company:** Sustainability & Green Tech, Technology & Software, Lifestyle & Creative, FMCG (Food & Beverage), Finance & Fintech, Education & EdTech, Healthcare & Wellness, Telecommunications & Media
- **Tipe organisasi EO:** Creative Community, Technology Community, Student Organization / BEM, Community Organizer, Campus Event Committee, Sports & Esports Club, Non-Profit / Social Impact NGO
- **Kebutuhan sponsorship [ASUMSI]:** Dana, Produk/In-kind, Media Partner, Venue, Logistik

## Keputusan sementara

Semua **[ASUMSI]**. Konfirmasikan ke tim.

| # | Topik | Yang dipakai di desain |
|---|---|---|
| 1 | Kapan chat proposal terbuka | Saat `IN_REVIEW`, mengikuti Gambar 3 di PRD. Gambar 2 hanya menunjukkannya setelah Accept |
| 2 | Proposal setelah I'm Interested | Memakai chat yang sama: satu chat terbuka per pasangan Company dan Event |
| 3 | Akun belum diverifikasi | Bisa melengkapi profil dan mencari. Belum bisa menyimpan, membuat Event, mengirim proposal, I'm Interested, atau chat. Mengikuti banner Explore Mode di aplikasi PHP |
| 4 | Notifikasi Reject | Dikirim ke EO, karena EO yang mengirim proposal. Story Company no. 9 di PRD menulis sebaliknya |
| 5 | File proposal | PDF, maksimal 5 MB, mengikuti aplikasi PHP. PRD tidak menyebut angka |
| 6 | Kirim ulang setelah Reject | Hanya setelah Company membuka percakapan baru |
| 7 | Profil dan direktori | Hanya bisa dilihat setelah login |
| 8 | Bahasa | Indonesia. Istilah PRD seperti "I'm Interested" dan "Partner Kami" dipertahankan |
| 9 | Menghapus Event | Hanya bisa bila belum ada proposal atau percakapan, mengikuti aplikasi PHP |
| 10 | Proposal ganda | Satu proposal berjalan (Baru atau Ditinjau) per pasangan Company dan Event. Aplikasi PHP belum mencegahnya |

## Pertanyaan terbuka untuk tim

1. Apakah halaman Admin termasuk pekerjaan UI ini?
2. Aplikasi PHP punya hal yang tidak ada di PRD: halaman dan tag SDG, laporan cetak, status Event Draft/Closed, target dana, dan estimasi peserta. Apakah perlu didesain? Saat ini **belum** ada di `PAGES.md`.
3. Bagaimana pengguna memulihkan chat terenkripsi di perangkat baru? Jika memakai PIN, perlu tambahan layar buat PIN dan masukkan PIN. Layar ini **belum** ada di `PAGES.md`.
4. Apakah daftar pilihan dari database sudah final, dan apa isi Kebutuhan sponsorship?
