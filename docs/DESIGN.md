# DESIGN.md — Design System Sponsort

**Sumber utama:** gambar di `design-reference/`, diterapkan pada frame **v2** di dokumen pen.dev `Sponsort` (P02, E01, C02, C03, dan "UI Components v2"). Frame "Sponsort — Design System" dan desain tanpa tanda v2 tidak lagi menjadi acuan.

**Pengecualian:** P01 mengikuti `Homepage.svg` buatan pengguna (frame `P01 Homepage / Desktop`), dengan font dan warnanya sendiri. Lihat bagian Homepage.

**Status:** gaya v2 disetujui pada 8 Desember 2026. Semua halaman berikutnya selain P01 mengikuti gaya ini, ditambah revisi pengguna pada 9 Desember 2026 (lihat Pola dari revisi pengguna).

## Arah visual

**Biru, terang, tepercaya, mudah dipindai.** Kedua pihak sedang menilai calon mitra, jadi informasi harus mudah dibandingkan.

- Biru terang untuk aksi, menu aktif, dan satu blok fokus per halaman. Warna lain hanya untuk status.
- Latar gradien putih ke biru muda dengan kartu putih membulat tanpa garis tepi. Tombol dan menu berbentuk pil. Bayangan hanya untuk elemen yang melayang (modal, menu).
- Jangan bungkus semuanya dengan kartu. Pakai kartu untuk item yang bisa dibuka dan panel dashboard; selain itu cukup spasi dan garis.
- Profil EO dan Company terasa seperti website profesional, bukan formulir.
- Hindari glassmorphism, emoji sebagai ikon, dan animasi kilau berulang pada tombol.

## Referensi

Ambil pola susunannya, bukan logo, ilustrasi, atau teksnya.

| File di `design-reference/` | Yang diambil | Yang tidak dipakai | Untuk |
|---|---|---|---|
| `3650b5182557681.652fd19697194.png` (NovaSyncer) | **Acuan utama auth:** form putih di kiri, panel biru di kanan berisi potongan UI produk | Login Google/Facebook, titik carousel | P02–P04 |
| `original-671257b7492748d101b1a4dde75c0d77.webp` (Easymail) | Syarat password yang tercentang langsung, tombol kembali, tombol pil dengan lingkaran panah, wadah membulat di atas latar biru muda | Input garis bawah, teks abu pucat, login sosial | O01–O06 |
| `04fade4be3faa1b5b496554f24b1830a.jpg` (myEdlinks) | Sapaan bahasa Indonesia, kata kunci berwarna di judul | Ilustrasi 3D, placeholder sebagai label | P02, O02 |
| `240fc0dfeea2f9fb41715c2481d1ce63.webp` (Kolibri Works) | Kartu ringkasan UI di atas panel biru | Donut chart | P02 |
| `still-d468217dc31643814605976117dfd4cc.webp` (Exylon) | **Acuan gaya dashboard:** menu pil di atas, judul besar berhuruf tipis, satu blok biru sebagai fokus, radius besar. Susunan kartu dan diagramnya khusus Sponsort | Navigasi ikon tanpa label, grafik dekoratif | E01, C01 |
| `images (1).jpeg` (StarAdmin) | Sapaan, angka tanpa kotak, kartu biru di samping kartu putih | Sidebar, grafik performa | E01, C01 |
| `images (2).jpeg` (Architect) | Linimasa aktivitas | Sidebar, kepadatan, warna yang terlalu banyak | E10, E13 |
| `image-25-1024x768.png` (Vaulto) | Jumlah di samping menu | Tema gelap, sidebar, grafik keuangan | Navigasi, E01 |

Grafik tren, pendapatan, dan persentase naik/turun tidak dipakai, karena analytics lanjutan di luar scope PRD. Ganti dengan jumlah proposal per status, aktivitas, dan daftar yang perlu ditindaklanjuti.

## Warna

Nama di bawah dipakai sama persis di pen.dev (`$app-blue`) dan CSS (`var(--app-blue)`).

| Token | Nilai | Pemakaian |
|---|---|---|
| `app-bg-start` → `app-bg-end` | `#FBFCFF` → `#CFE8FE` | Gradien latar halaman, dari atas ke bawah |
| `app-surface` | `#FFFFFF` | Form, tombol terang, menu. Kartu dashboard memakai putih 85% |
| `app-soft` | `#F1F6FF` | Tombol ikon di dalam kartu, latar sekunder |
| `app-ink` | `#1B2233` | Teks utama |
| `app-muted` | `#566074` | Teks pendukung, placeholder |
| `app-line` | `#E3EAF5` | Garis pemisah, garis tepi tombol dan menu putih, latar tombol nonaktif |
| `app-control` | `#7C89A3` | Tepi input dan checkbox |
| `app-blue` | `#1F55E6` | Tombol utama, link, menu aktif, blok fokus, garis fokus |
| `app-danger` | `#FF2626` | Aksi menghapus dan membuang perubahan. Disamakan dengan pilihan pengguna di Hapus Filter |
| `app-blue-hover` | `#1A49CB` | Tombol utama saat hover dan ditekan |
| `app-blue-mid` | `#60A0FC` | Batang Direspons, bidang dekoratif |
| `app-blue-light` | `#91BFFE` | Batang Dilihat |
| `app-blue-pale` | `#BCD6FE` | Avatar, batang data, latar halaman auth |
| `app-blue-soft` | `#E6EFFF` | Catatan angka, chip terpilih |
| `app-on-blue` | `#FFFFFF` | Teks di atas `app-blue` |
| `app-on-blue-muted` | `#DCE8FF` | Teks pendukung di atas `app-blue` |
| `app-neutral` | `#C9D3E3` | Avatar percakapan tertutup |

EO dan Company memakai biru yang sama. Role dibedakan lewat label dan navigasi.

### Status

Badge selalu berupa titik + label.

| Status PRD | Label | Teks | Latar | Titik data |
|---|---|---|---|---|
| `NEW` | Baru | `app-new` `#1B49C4` | `app-blue-soft` | `app-blue` |
| `IN_REVIEW` | Ditinjau | `app-review` `#7A4E00` | `app-review-soft` `#FFF0D2` | `app-review-solid` `#B87400` |
| `ACCEPTED` | Diterima | `app-accepted` `#17663A` | `app-accepted-soft` `#DFF5E8` | `app-accepted-solid` `#1F8A4C` |
| `REJECTED` | Ditolak | `app-rejected` `#A92A22` | `app-rejected-soft` `#FDE7E4` | `app-rejected-solid` `#C8372D` |

Pesan error memakai `app-rejected`. Aksi menghapus memakai `app-danger` `#FF2626`: teks merah untuk aksi kedua, tombol merah dengan teks putih untuk aksi utama. Titik data selalu disertai teks berisi jumlah dan label.

## Tipografi

**Outfit** (Google Fonts) untuk semua teks selain P01, cadangan `system-ui, sans-serif`. Judul dashboard dibuat besar dan tipis, bukan tebal.

| Gaya | Desktop | Mobile | Berat | Line height |
|---|---|---|---|---|
| H1 dashboard | 44 | 34 | 400 | 1.15 |
| H1 halaman detail | 52 | 34 | 400 | 1.15 |
| H1 auth dan onboarding | 36 | 30 | 500 | 1.15 |
| H2 (judul kartu) | 22 | 22 | 400 | 1.4 |
| Angka di kartu fokus | 28 | 28 | 400 | 1.2 |
| Angka di batang data | 20 | 20 | 500 | 1.2 |
| Body | 16 | 16 | 400 | 1.45 |
| Nama, tombol | 16 | 16 | 500 | 1.4 |
| Label form | 15 | 15 | 500 | 1.45 |
| Small | 14 | 14 | 400 | 1.4 |

- Ukuran terkecil 14px, kecuali label bottom bar dan angka notifikasi (12px) dan potongan UI dekoratif di panel auth (13px).
- Jarak huruf judul: -0.02em mulai 44px, -0.015em untuk 30–36px. Teks lain 0.
- Judul memakai `text-wrap: balance`, paragraf memakai `text-wrap: pretty`, supaya tidak ada satu kata sendirian di baris terakhir.
- Panjang baris teks paragraf maksimal ±70 karakter.
- Pakai sentence case. Angka di tabel memakai `tabular-nums`.

## Spasi, radius, bayangan

- **Spasi:** `space-1` 4 · `space-2` 8 · `space-3` 12 · `space-4` 16 · `space-6` 24 · `space-8` 32 · `space-12` 48 · `space-16` 64
- **Radius:** `app-radius-control` 16 (input, pesan) · `app-radius-card` 28 (kartu; 24 di mobile) · `app-radius-shell` 36 (wadah auth, modal) · pil untuk tombol, menu, dan badge
- **Radius bertumpuk:** radius dalam = radius luar dikurangi jaraknya, bila jaraknya lebih kecil dari radius luar. Contoh: wadah auth 36 dengan jarak 14, jadi panelnya 22.
- **Tombol dan menu putih** punya garis tepi 1px `app-line`, supaya tetap terlihat di latar terang.
- **Bayangan:** hanya elemen melayang, `0 8px 24px rgba(11, 42, 122, 0.12)`

## Layout

| Ukuran | Lebar | Frame pen.dev | Aturan |
|---|---|---|---|
| Mobile | < 768 | 390 | 1 kolom, gutter 16, bottom bar |
| Tablet | 768–1199 | 834 | 2 kolom kartu, gutter 24 |
| Desktop | ≥ 1200 | 1440 | Konten maks. 1344, gutter 48 |

- **Setelah login:** menu pil di atas pada desktop, selalu ikon + label. Di mobile dan tablet, top bar + bottom bar berbentuk pil. Tidak ada sidebar.
- **Homepage (P01):** lihat bagian Homepage di bawah.
- **Pencarian:** judul dan kolom cari sebaris, direktori kategori berupa pil, filter 300px di kiri, hasil berupa baris lebar supaya mudah dibandingkan. Di mobile, hasil menjadi kartu dan filter menjadi panel layar penuh.
- **Detail:** informasi dalam satu kartu di kiri, kolom 420px di kanan berisi kartu aksi biru dan ringkasan pemiliknya. Di mobile, kartu aksi tampil tepat setelah judul.
- **Auth (P02–P04):** wadah putih membulat di atas latar biru muda. Form (maks. 440px) di kiri, panel `app-blue` di kanan berisi potongan UI Sponsort. Di mobile dan tablet, panel dan wadah hilang. Layar pesan (link dikirim, link kedaluwarsa, berhasil) memakai gaya empty state.
- **Halaman teks (P05, P06):** daftar isi 340px di kiri dan tetap terlihat saat digulir, isi dokumen dalam satu kartu di kanan dengan lebar teks maksimal 720px. Di mobile, daftar isi menjadi kartu yang bisa dibuka.
- **Halaman publik selain P01:** top bar berisi logo, Masuk, dan Daftar (mobile: logo dan Masuk).
- **Onboarding (O01–O07):** wadah yang sama, form 560px, panel 480px. Isi panel: O02 informasi yang perlu disiapkan, O03–O06 pratinjau profil yang berubah mengikuti isian, O07 profil yang bisa dilengkapi. O01 tanpa panel, dua kartu role berdampingan. Indikator langkah O01–O06 selalu di posisi yang sama. Di mobile dan tablet wadah dan panel hilang, kecuali panel O07 yang tampil di bawah tombol.
- **Detail proposal (E10):** status berupa bar di bagian paling atas kartu kiri, bukan badge di bawah judul (lihat Pola dari revisi pengguna). Di bawahnya linimasa tiga tahap (mendatar di desktop, menurun di mobile), alasan, file, dan Event. Kartu di kanan biru hanya bila ada aksi lanjutan; untuk Baru dan Ditolak kartunya putih.
- **Detail proposal Company (C07):** susunan sama dengan E10, judulnya nama Event. Pratinjau PDF di panel `app-soft` radius 20 dengan tombol halaman 44px di bawahnya. Kartu kanan berisi Accept (putih) dan Reject (garis putih). Tombol Reject di dalam modal memakai `app-danger`.
- **Pilihan satu jawaban:** radio 22px, tinggi baris 44px; terpilih berupa cincin `app-blue` 7px, galat memakai garis `app-rejected` dan pesan di bawah daftar.
- **Profil (E06):** header biru selebar halaman berisi logo, nama, industri, kota, dan tombol aksi. Di bawahnya Tentang di kiri dan Kontak 420px di kanan, lalu Partner Kami selebar halaman. Bagian tanpa isi disembunyikan.
- **Profil EO (C04):** sama dengan E06, tanpa tombol di header. Partner Kami diganti daftar Event selebar halaman.
- **Event tersimpan (C05):** baris seperti E07; tanggal tanpa kotak, sisa hari di kolom sendiri.
- **Edit profil (E14):** form seperti E03 dengan bagian yang dipisah garis. Kolom kanan berisi kelengkapan profil, lalu pratinjau di atas `app-blue`. C10 sama, ditambah kartu Partner Kami di bawah pratinjau.
- **Pengaturan akun (E15, C11):** email, password, dan notifikasi di kiri; unduh data dan hapus akun 420px di kanan.
- **Form (E03):** form dalam satu kartu di kiri, kolom 420px di kanan berisi pratinjau di atas `app-blue`. Tombol di kanan bawah form. Di mobile pratinjau hilang.
- **Dashboard:** judul besar, lalu baris kartu dengan jarak 20. Satu baris berisi kartu 540 dan kartu yang mengisi sisanya, atau satu kartu selebar halaman untuk tabel. Blok biru hanya untuk hal yang perlu ditindaklanjuti (atau langkah awal pada akun baru). Kartu dalam satu baris sama tinggi. Jumlah proposal per status di E01 dan C01 memakai baris Angka status di Pola dari revisi pengguna.
- **Diskusi (E12):** daftar 420px + ruang chat dalam dua kartu sama tinggi. Urutan ruang chat: Company, konteks Event/proposal, keterangan enkripsi, pesan, kolom tulis. Pesan sendiri `app-blue` di kanan, pesan lawan `app-soft` di kiri, pesan terbaru selalu terlihat. Di mobile menjadi dua layar, dan layar chat tanpa top bar dan bottom bar.
- **Diskusi Company (C08):** susunan sama dengan E12. Untuk I'm Interested, ruang chat berisi ikon besar dan judul seperti empty state, dan kolom tulis melebar ke atas mengikuti panjang template dengan tombol kirim di kanan bawah. Diskusi ditutup: tombol I'm Interested selebar panel.
- **Partner Kami (E11):** permintaan di kiri, pratinjau 420px di atas `app-blue` di kanan, lalu daftar "Sudah dijawab" selebar halaman.
- **Notifikasi (E13):** tanggal 200px di kiri, kartu per hari di kanan. Belum dibaca: teks tebal 600 dan titik biru. Di mobile tanggal di atas kartunya.

## Homepage (P01)

Hanya untuk P01. Jangan pakai token ini di halaman lain, dan jangan pakai token `app-*` di P01.

| Token | Nilai | Pemakaian |
|---|---|---|
| `home-font` | Plus Jakarta Sans | Semua teks. Label bulan dan "Tawaran Baru" memakai font monospace |
| `home-navy` | `#081F5C` | Judul, footer, lapisan di atas foto |
| `home-blue` | `#334EAC` | Tombol, link, nomor langkah |
| `home-mid` | `#7096D1` | Gradien judul dan batang data |
| `home-sky` | `#D0E3FF` | Badge, batang data |
| `home-pale` | `#BAD6EB` | Avatar, lingkaran partner |
| `home-text` | `#475569` | Paragraf |
| `home-muted` | `#64748B` | Teks pendukung |

- **Lebar:** frame 1920, konten 1344 di tengah untuk semua bagian. Linimasa Cara Kerja 1024 di tengah.
- **Jarak:** antarbagian 120, antarkartu 24. Navigasi setinggi 88.
- **Tipografi:** judul bagian 56 (700 atau 800), "Apa Itu SponSort" 64, ajakan 40, judul langkah dan kartu role 32, pengantar 24, paragraf 14–18.
- **Kartu sejajar** selalu sama tinggi, dengan tombol, link, dan hashtag rata di bawah.
- **Mobile (390):** tepi 20, antarbagian 72, antarkartu 16. Navigasi setinggi 72 berisi logo, Masuk, dan tombol menu. Judul hero 34, judul bagian 30, pengantar 16, paragraf 14–15.
  - Kartu hero, kartu role, alasan, dan testimoni bertumpuk satu kolom. Apa Itu SponSort dan angka ajakan menjadi 2×2.
  - Cara Kerja: nomor dan garis di kiri, teks lalu kartu contoh di kanan, semua rata kiri.
  - Partner: orbit diperkecil selebar layar, semua partner tetap tampil.
  - Baris judul boleh terpotong di tempat lain, tetapi teksnya tetap sama.
- **Foto:** file dari SVG hanya sekitar 512×286 px. Minta foto asli sebelum membuat HTML.

## Komponen

Buat sebagai komponen reusable di pen.dev sebelum mendesain halaman.

| Komponen | Varian dan state |
|---|---|
| Button | primary, light, ghost, danger · pil dengan teks di tengah, tanpa ikon · lingkaran ikon di kanan hanya bila ikonnya menjelaskan aksi · default, hover, ditekan, focus, disabled, loading · tinggi 52 |
| Input, Textarea, Select, Date | default, focus, terisi, error, disabled · label selalu terlihat di atas · tinggi input 52 |
| Choice chip | default (ikon `plus`), terpilih (`app-blue`, teks putih, ikon `check`), focus · lebar sama di kedua state supaya chip lain tidak bergeser |
| Checkbox | kosong, terpilih, focus |
| Filter chip | dengan tombol hapus |
| Pil kategori | default, terpilih, selalu dengan jumlah |
| Kartu aksi | biru bila ada aksi yang bisa dilakukan; putih bila Event selesai atau akun belum diverifikasi |
| Status badge | 4 status + netral |
| Baris tindak lanjut | ikon, judul, konteks, satu aksi · seluruh baris bisa diklik |
| Perjalanan proposal | Mengikuti baris Angka status di Pola dari revisi pengguna: tanpa batang, hanya 4 kolom angka besar berwarna |
| Titik proposal per Event | satu titik = satu proposal, warna sesuai status, selalu dengan teks jumlah |
| Langkah awal | aktif, menunggu, terkunci |
| Syarat password | belum, terpenuhi |
| Panel auth | versi masuk, versi onboarding EO, versi onboarding Company |
| Event card | baris di desktop, kartu di mobile · default, hover, tersimpan, selesai · tanpa foto, karena data Event di PRD tidak memuat gambar |
| Company card | dengan logo, tanpa logo (inisial), tersimpan |
| Tombol simpan | ikon `bookmark`: belum, tersimpan |
| Upload file | kosong, drag, mengunggah, selesai, error · lihat frame `E08 Kirim proposal v2 / State unggah file` |
| Baris proposal | baris tabel di desktop, kartu di mobile |
| Linimasa proposal | dikirim, dilihat, direspons |
| Modal | Accept, Reject, konfirmasi hapus, keluar tanpa menyimpan · lebar 500 (mobile: selebar layar dikurangi gutter), radius 36 (mobile 28), latar `rgba(11, 27, 77, 0.5)` · judul menyebut nama benda yang terdampak |
| Banner | info, peringatan, belum diverifikasi |
| Toast | berhasil, gagal, dengan Urungkan |
| Sakelar | aktif (`app-blue`), nonaktif (garis `app-control`) · 52×32, area sentuh 44 · di form, sakelar di kiri labelnya; di daftar pengaturan, di kanan baris |
| Menu akun | nama dan email, lalu item 48px berikon · lebar 280, radius 24 · mobile: panel dari bawah |
| Gelembung chat | masuk, keluar, gagal terkirim |
| Navigasi | header publik, menu pil, top bar, bottom bar (versi EO dan Company) · lonceng dan menu menampilkan jumlah yang belum dibaca |
| Langkah onboarding | teks "Langkah x dari 4" dan empat ruas; ruas yang sudah dicapai `app-blue`, sisanya `app-blue-pale` |
| Kartu role | default (putih), terpilih (`app-blue`), focus · radio di kanan atas, seluruh kartu bisa diklik |
| Empty state | ikon besar, judul, satu atau dua kalimat, satu tombol · lihat Pola dari revisi pengguna |
| Skeleton | kartu, baris, profil |

**Aturan tombol:** satu tombol utama per area. I'm Interested dan Kirim Proposal memakai `primary`; Simpan di sampingnya memakai `light`.

**Logo:** lingkaran gradien dengan simbol tak hingga dan tulisan SponSort, sama dengan homepage, di semua halaman.

**Ikon:** Lucide, 20px, stroke 2. Tombol yang hanya berupa ikon wajib punya nama aksesibel.

## Pola dari revisi pengguna

Diambil dari revisi langsung pengguna di pen.dev. Pakai di semua desain berikutnya. Kalau bertentangan dengan bagian lain di file ini, bagian ini yang berlaku.

| Pola | Aturan | Contoh di pen.dev |
|---|---|---|
| Pencarian | Kolom lebar yang mengisi ruang dari judul sampai tombol di kanannya, bukan tombol kecil. Tinggi 52, radius 26, tanpa isi warna, garis tepi `app-blue` 1,5px. Teks 16 tebal 500 `app-blue` di kiri; kata yang sudah diketik `app-ink`. Di kanan, lingkaran putih 40px dengan ikon cari `app-blue`, tanpa tombol "Cari" dan tanpa ikon di kiri. Sama di dashboard dan halaman pencarian, desktop dan mobile. Di HTML, area klik lingkaran minimal 44px. Tidak berlaku untuk tombol Cari Company di dalam kartu (E04, empty state), dan tidak lagi berlaku untuk pasangan Cari Company + Buat Event di dashboard EO (lihat baris Tombol Cari Company dan Buat Event) | C01 Desktop |
| Tombol Cari Company dan Buat Event | Ikuti komponen `V2 Button/light` dan `V2 Button/primary` di UI Components v2 apa adanya, tanpa override warna. Cari Company: isi `app-surface`, garis tipis `app-line`, teks 16/500 `app-ink`, ikon `search` `app-blue` tanpa lingkaran. Buat Event: isi `app-blue`, teks 16/500 putih, ikon `plus` putih tanpa lingkaran. Tinggi 52, radius 26. Lebar boleh diatur (Cari Company mengisi ruang di header E01 desktop, keduanya selebar layar di mobile). State di UI Components v2 / Interaksi juga tanpa lingkaran (revisi 9 Des 2026) | UI Components v2 |
| Tombol Tolak dan Setujui | Di E11 Partner Kami (latar kartu putih): Tolak memakai `V2 Button/light teks` dengan garis merah `#FF0000` dan teks merah `#FF0808`; aksi setuju (Setujui, atau Unggah Logo saat belum punya logo) memakai `V2 Button/primary teks` biru. Desktop: dua tombol lebar 250, tinggi 52, baris diberi padding kiri-kanan 78 dan dibuat berjauhan (space between). Mobile: dua tombol sama lebar berdampingan, jarak 12. Di C07 (kartu biru "Tertarik dengan proposal ini?"), Reject memakai gaya Tolak merah yang sama, sedangkan Accept tetap tombol putih karena tombol biru tidak terlihat di atas kartu biru. Tombol Reject biru di modal konfirmasi tidak berubah (revisi pengguna 9 Des 2026) | E11 Desktop |
| Teks modal rata tengah | Di semua kotak konfirmasi (modal), judul dan teks penjelasannya rata tengah, desktop dan mobile: Hapus Event, Keluar tanpa menyimpan, Hapus akun, Accept dan Reject proposal. Isian form di dalam modal (label, pilihan alasan, kolom password, pesan error) tetap rata kiri. Tombol tetap di bawah (revisi pengguna 10 Des 2026) | E02 Desktop / Hapus Event |
| Judul kartu tebal | Semua judul kartu dan panel memakai tebal 700 (ukuran tetap, umumnya 22): judul bagian dashboard dan detail, judul panel samping (Pratinjau profil, Setelah ini), judul kartu aksi (Tertarik dengan proposal ini?), judul status di E10/C07, judul permintaan E11, dan judul Filter. Judul halaman, judul modal, nama orang/Company/Event, dan angka tidak ikut ditebalkan (revisi pengguna 10 Des 2026) | E01 Desktop |
| Tombol aksi | Teks di tengah tanpa lingkaran ikon. Jangan menambah panah sebagai hiasan. Ikon dipertahankan bila punya arti, misalnya `plus` di Buat Event dan `search` di pencarian | Lengkapi Profil, Lihat 14 Event |
| Tombol di dalam kartu | Selebar isi kartu, kecuali tombol tunggal di empty state dan kartu pesan (lihat Tombol empty state) | Lengkapi Profil |
| Empty state | Semua isi di tengah kartu. Ikon besar `app-blue` tanpa kotak berwarna, mengikuti revisi desktop: area 130×134, ikon 86 (mobile 112×116, ikon 74). Desktop dan mobile sama. Judul tebal 700, ukuran 28 (mobile 24). Penjelasan `app-muted` 16, satu kalimat per baris di desktop. Tombol mengikuti baris Tombol empty state | E09 Desktop / Belum ada |
| Angka status | Jumlah proposal per status di dashboard (E01 Perjalanan proposal, C01 Proposal masuk) tanpa batang atau diagram. Desktop 4 kolom sama lebar (jarak 16), mobile 2×2 (jarak 16 ke samping, 20 ke bawah). Setiap kolom: kotak warna 12 radius 4 + nama status 15/500 `app-ink`, angka 68 tebal normal berwarna, lalu arti singkat 14 `app-muted`. Warna angka pilihan pengguna: Baru `#1B49C4`, Ditinjau `#FFA200`, Diterima `#1E8A4B`, Ditolak `#C7382E`; kotak warna Ditinjau tetap `app-review-solid`. Catatan "Diterima berarti … bukan kontrak" di bawah. Subjudul E01: "14 proposal terkirim. Warna menunjukkan status setiap proposal sekarang." Tidak dipakai di state Akun baru, yang tetap berupa Arti status proposal | E01 Desktop |
| Tombol empty state | Satu tombol aksi di empty state dan kartu pesan (Belum ada, Tidak ada hasil, Pratinjau gagal, link dikirim/kedaluwarsa, password diganti, 404) dibuat ringkas di tengah, bukan selebar kartu: lebar minimal 210 (lebih lebar bila teksnya panjang, padding 24), tinggi 52, teks 18 di tengah, tanpa ikon. Warna tetap sesuai aksinya: biru untuk aksi biasa, merah `app-danger` (`#FF2626`) untuk Hapus Filter. Sama di desktop dan mobile | E05 Desktop / Tidak ada hasil |
| Aksi menghapus | Merah, tanpa ikon silang. Tidak memakai biru | Hapus Semua, Hapus Filter |
| Status di halaman detail | Bar selebar isi kartu di bagian paling atas kartu utama, 16px dari tepi atas. Memakai warna badge statusnya, teks 14 tebal 500 di tengah, tanpa titik. Di bawah judul halaman tidak ada badge. Di tabel dan daftar, status tetap badge kecil dengan titik | E10 Desktop: Baru, Ditinjau, Diterima |
| Tanggal Event | Angka dan bulan di atas putih, tanpa kotak biru | Event aktif di E01 |

Arahnya: kurangi hiasan, biarkan teks yang bicara, dan beri warna hanya pada hal yang punya arti.

## Foto dan gambar

Foto dipakai untuk menunjukkan orang dan kegiatan nyata: tim EO, suasana Event, dan perusahaan. Foto tidak dipakai sebagai hiasan. Semua foto mockup ada di frame `Pustaka foto v2`, satu foto untuk setiap Event, Company, dan EO.

### Di mana foto dipakai

| Halaman | Slot | Desktop | Mobile |
| --- | --- | --- | --- |
| C04 Profil EO · E06 Profil Company | Sampul di header profil, menggantikan isi biru, dengan gradasi gelap di bawah | lebar penuh, tinggi 300, radius 28 | header penuh (tinggi mengikuti isi), radius 28 |
| C04 · E06 | Galeri "Kegiatan kami" (EO) / "Kegiatan sponsorship" (Company) setelah Tentang, 3 foto | 3 kolom, tinggi 200, radius 20 | 220 × 165, radius 16, digeser ke samping (foto terakhir terpotong sebagai tanda bisa digeser) |
| C03 Detail Event · E04 Detail Event (pemilik) | Sampul Event di bagian atas kartu Informasi Event | lebar kartu, tinggi 320, radius 20 | lebar kartu, tinggi 200, radius 20 |
| Daftar Event: C01, C02, C04, C05, E01, E02, E08 | Gambar kecil di antara tanggal dan nama | 96 × 72, radius 16 (di dashboard dan E08: 80 × 60, radius 14) | kartu: foto di atas kartu, lebar penuh × 160, radius 16; baris dashboard: 56 × 56, radius 14 |
| Daftar Company: E05, E07 | Foto menggantikan inisial | 96 × 72, radius 16 | foto di atas kartu, lebar penuh × 160, radius 16; inisial tetap sebagai logo |
| E01 Company tersimpan | Foto di atas kartu kecil, inisial tetap | lebar kartu × 110, radius 14 | sama |
| E10 Detail proposal | Foto menggantikan ikon kalender di baris Event | 80 × 60, radius 14 | 56 × 56, radius 14 |
| E14 · C10 Pratinjau profil | Sampul di atas kartu pratinjau | lebar kartu × 96, radius 14 | sama |

C07 tidak diberi gambar kecil Event karena judul halaman dan pratinjau PDF sudah menunjukkan Event-nya. Form, Diskusi, Notifikasi, Pengaturan akun, auth, onboarding, Syarat, Privasi, dan 404 tidak memakai foto karena halaman itu untuk bekerja. Homepage (P01) tetap memakai foto dari desainnya.

### Kolom unggah

- **E03 Buat/edit Event:** kolom "Foto sampul" setelah Deskripsi. Desktop: pratinjau 192 × 108 di kiri, tombol "Ganti Foto" dan teks bantuan di kanan. Mobile: pratinjau selebar form × 170, tombol selebar form di bawahnya. Kosong: kotak garis putus-putus `app-blue-soft` dengan ikon upload di tengah. Foto Event opsional dan tanpa ukuran minimum, maks. 5 MB; Event tanpa foto memakai ikon kalender. Foto contoh pustaka hanya untuk Event data contoh (keputusan pengguna 11 Des 2026).
- **E14 · C10 Edit profil:** bagian baru "Foto" setelah Logo, berisi Foto sampul (pratinjau 320 × 180 di desktop) dan Galeri kegiatan (3 kotak). Kotak kosong memakai `app-blue-soft` dengan ikon `image-plus` dan teks "Tambah foto" (mobile hanya ikon).
- **Format:** JPG, PNG, atau WEBP, maks. 5 MB. Sampul min. 1600×900, galeri opsional dan maks. 3 foto.
- Tombol memakai `V2 Button/light teks` (`QYPSz`), sama dengan "Ganti Logo".

### Aturan

- **Satu sampul per halaman.** Gambar lain cukup gambar kecil atau galeri.
- **Satu entitas, satu foto.** Ambil fill dari `Pustaka foto v2`, jangan mencari foto baru untuk entitas yang sudah ada.
- **Teks di atas foto** hanya di sampul profil. Desktop memakai gradasi `app-ink` dari 0% (20% dari atas) ke 85% di bawah. Mobile memakai 40% di atas sampai 90% di bawah karena teks dan tombol menutupi hampir seluruh foto. Teks putih harus tetap kontras ≥ 4,5:1.
- **Isi foto:** kegiatan nyata, cahaya alami, candid, orang beragam. Hindari foto dengan tulisan atau logo merek, hitam-putih, siluet, ruangan kosong, abstrak, jabat tangan berpose, dan wajah terpotong.
- **Nada warna** hangat sampai netral, tidak terlalu jenuh, supaya tidak bertabrakan dengan `app-blue`.
- **Tanpa foto:** profil tetap memakai header biru (lihat state "Profil minimal"). Gambar kecil kosong memakai kotak `app-blue-soft` dengan ikon `app-blue` (calendar untuk Event, building-2 untuk Company).
- **Inisial di avatar** tetap sebagai cadangan logo. Bila logo sudah diunggah, logo menggantikan inisial.
- **Avatar berisi gambar (revisi pengguna 10 Des 2026):** semua lingkaran avatar di desain diisi gambar, bukan inisial, seperti foto profil di homepage. EO memakai foto orang (headshot, wajah jelas, berwarna, latar tenang). Company memakai logo: simbol putih sederhana di atas warna solid, tanpa teks. Avatar akun di header: Northstar Collective (foto orang) di semua halaman EO, Lentera Media (logo) di semua halaman Company. Sumbernya frame "Pustaka avatar v2" di pen.dev; satu entitas selalu memakai gambar yang sama di semua frame. Teks inisial tetap ada tapi disembunyikan, sebagai cadangan di HTML bila gambar gagal dimuat.
- **Komponen:** `V2 Event row` dan `V2 Event card mobile` sudah punya layer "Foto Event". Ganti fill-nya per instance.

### Sumber foto

Foto di pen.dev berasal dari Unsplash dan hanya untuk mockup. Nama fotografer tersimpan di metadata layer. Kata kunci stok yang dipakai tertulis di label setiap foto di `Pustaka foto v2`. Di produk, foto berasal dari unggahan EO dan Company.

### Saat dibuat HTML

- `<img>` dengan `width` dan `height`, `object-fit: cover`, dan `aspect-ratio` sesuai slot supaya halaman tidak bergeser saat foto dimuat.
- `loading="lazy"` untuk foto di bawah layar pertama. Format WEBP dengan `srcset` 1x dan 2x.
- `alt` menjelaskan isi foto, misalnya "Peserta EcoYouth Workshop menanam pohon". Gambar kecil di samping nama Event atau Company memakai `alt=""` karena namanya sudah tertulis.
- Galeri mobile: `overflow-x: auto` dengan `scroll-snap-type: x mandatory`.

## Interaksi dan gerak

Tampilan tiap state ada di frame "UI Components v2 / Interaksi".

Easing di `tokens.css`:

```css
--ease-out: cubic-bezier(0.23, 1, 0.32, 1);
--ease-drawer: cubic-bezier(0.32, 0.72, 0, 1);
```

| Elemen | Gerak | Durasi |
|---|---|---|
| Semua yang bisa ditekan | `scale(0.97)` saat `:active`; baris lebar cukup berubah warna | 160ms `--ease-out` |
| Hover | Hanya warna, di dalam `@media (hover: hover) and (pointer: fine)` | 150ms `ease` |
| Dropdown, menu akun | Dari `scale(0.95)` dan opacity 0, `transform-origin` di sisi tombolnya | Masuk 180ms, keluar 120ms `--ease-out` |
| Modal | Dari `scale(0.97)` dan opacity 0, tetap di tengah | Masuk 220ms, keluar 160ms `--ease-out` |
| Panel filter mobile | `translateY(100%)` ke 0 | Masuk 320ms, keluar 240ms `--ease-drawer` |
| Toast | Masuk dan keluar dari bawah | 400ms `ease` |
| Simpan Event/Company | Ikon berganti dengan opacity | 150ms `ease` |

- **Tanpa animasi:** pindah halaman, paginasi, hasil pencarian dan filter, batang dan angka dashboard, serta semua aksi dari keyboard.
- Animasikan hanya `transform` dan `opacity`. Jangan pakai `transition: all`, `ease-in`, atau mulai dari `scale(0)`.
- Pakai CSS transition dengan `@starting-style`, bukan keyframes, supaya bisa dibatalkan di tengah jalan. Spinner boleh memakai keyframes `linear`.
- **Tidak ada lompatan layout.** Pesan error menempati ruang yang sudah ada, dan lebar tombol tidak berubah saat memuat.
- Toast berhenti menghitung waktu saat kursor atau fokus ada di atasnya dan saat tab tidak aktif.
- Yang tidak bisa diklik tidak memakai warna aksi. Tag audiens dan kebutuhan memakai `app-soft` dengan teks `app-ink`.
- Angka yang dibandingkan memakai `tabular-nums` dan rata kanan.

## Aksesibilitas (WCAG 2.1 AA)

- Semua fungsi bisa dipakai dengan keyboard. Fokus: garis 2px `app-blue` (putih di atas biru), jarak 2px.
- Area sentuh minimal 44×44px.
- Error ditandai dengan teks dan ikon, bukan warna merah saja.
- Halaman tetap terbaca pada zoom 200% dan lebar 320px.
- Saat `prefers-reduced-motion`, hilangkan gerak dan skala. Perubahan warna dan opacity tetap ada.

## Gaya bahasa

- Bahasa Indonesia, sapaan "kamu", kalimat pendek.
- Tombol menyebut aksinya: "Kirim Proposal", bukan "Submit".
- Error menyebut solusinya: "File terlalu besar. Unggah PDF maksimal 5 MB."
- Tombol respons proposal memakai **Accept** dan **Reject** sesuai PRD; badge memakai **Diterima** dan **Ditolak**.
- Tanggal "12 Maret 2027", waktu "14.30 WIB".
- Data contoh harus realistis tetapi fiktif. Jangan memakai nama atau logo perusahaan asli.

## Bekerja di pen.dev

1. Pakai variabel dan komponen yang sudah ada. Komponen halaman ada di frame "UI Components v2".
2. Susun komponen di bagian atas kanvas, layar di bawahnya.
3. Letakkan gambar dari `design-reference/` di samping kanvas. Desain halaman prioritas 1 dulu: P01, P02, E01, C02, C03. Setujui gayanya sebelum lanjut.
4. Setiap layar punya frame desktop 1440 dan mobile 390. Tablet cukup untuk halaman yang susunannya berubah.
5. Nama frame: `C03 Detail Event / Desktop`. Untuk state: `C03 Detail Event / Desktop / Percakapan sudah ada`.
6. Auto layout pen.dev tidak mendukung wrap, margin, atau ukuran persen. Susun grid dari baris-baris terpisah, dan pakai `gap` serta `fill_container`.
7. Kalau nilai berubah di pen.dev, perbarui file ini juga.
