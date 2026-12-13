# PAGES.md — Daftar Halaman Sponsort

Satu ID = satu file HTML. Pakai ID yang sama untuk nama frame di pen.dev, misalnya `E01 Dashboard EO / Desktop`.

**Prioritas:** **1** = penentu gaya, kerjakan dulu · **2** = alur inti · **3** = pelengkap

## Ringkasan

| ID | Halaman | File | Prioritas |
|---|---|---|---|
| P01 | Homepage | `index.html` | 1 |
| P02 | Masuk | `masuk.html` | 1 |
| P03 | Lupa password | `lupa-password.html` | 3 |
| P04 | Buat password baru | `reset-password.html` | 3 |
| P05 | Syarat & Ketentuan | `syarat-ketentuan.html` | 3 |
| P06 | Kebijakan Privasi | `kebijakan-privasi.html` | 3 |
| P07 | Halaman tidak ditemukan | `404.html` | 3 |
| O01 | Pilih role | `daftar/role.html` | 2 |
| O02 | Buat akun | `daftar/akun.html` | 2 |
| O03 | Info dasar EO | `daftar/info-eo.html` | 2 |
| O04 | Info dasar Company | `daftar/info-company.html` | 2 |
| O05 | Preferensi EO | `daftar/preferensi-eo.html` | 2 |
| O06 | Preferensi Company | `daftar/preferensi-company.html` | 2 |
| O07 | Pendaftaran selesai | `daftar/selesai.html` | 2 |
| E01 | Dashboard EO | `eo/dashboard.html` | 1 |
| E02 | Event saya | `eo/event.html` | 2 |
| E03 | Buat/edit Event | `eo/event-form.html` | 2 |
| E04 | Detail Event (pemilik) | `eo/event-detail.html` | 2 |
| E05 | Cari Company | `eo/cari-company.html` | 2 |
| E06 | Profil Company | `eo/company-detail.html` | 2 |
| E07 | Saved Companies | `eo/tersimpan.html` | 3 |
| E08 | Kirim proposal | `eo/proposal-kirim.html` | 2 |
| E09 | Proposal terkirim | `eo/proposal.html` | 2 |
| E10 | Detail proposal (EO) | `eo/proposal-detail.html` | 2 |
| E11 | Request Partner Kami | `eo/partner.html` | 2 |
| E12 | Discussion Room (EO) | `eo/diskusi.html` | 2 |
| E13 | Notifikasi (EO) | `eo/notifikasi.html` | 3 |
| E14 | Edit profil EO | `eo/profil-edit.html` | 3 |
| E15 | Pengaturan akun (EO) | `eo/pengaturan.html` | 3 |
| C01 | Dashboard Company | `company/dashboard.html` | 2 |
| C02 | Cari Event | `company/cari-event.html` | 1 |
| C03 | Detail Event | `company/event-detail.html` | 1 |
| C04 | Profil EO | `company/eo-detail.html` | 2 |
| C05 | Saved Events | `company/tersimpan.html` | 3 |
| C06 | Proposal masuk | `company/proposal.html` | 2 |
| C07 | Detail proposal (Company) | `company/proposal-detail.html` | 2 |
| C08 | Discussion Room (Company) | `company/diskusi.html` | 2 |
| C09 | Notifikasi (Company) | `company/notifikasi.html` | 3 |
| C10 | Edit profil Company | `company/profil-edit.html` | 3 |
| C11 | Pengaturan akun (Company) | `company/pengaturan.html` | 3 |
| A01 | Verifikasi akun | `admin/verifikasi.html` | 3* |
| A02 | Kelola data | `admin/data.html` | 3* |

\* Halaman Admin menunggu konfirmasi tim. Jangan dikerjakan sebelum ada jawaban.

E12–E15 dan C08–C11 berlayout sama. Desain sekali, lalu ganti navigasi dan isi sesuai role.

## Navigasi

- **Publik:** logo, Beranda, Tentang Kami, Fitur, Partner, Masuk
- **EO:** Dashboard, Event Saya, Cari Company, Proposal, Diskusi, Tersimpan
- **Company:** Dashboard, Cari Event, Proposal Masuk, Diskusi, Tersimpan
- **Kanan atas setelah login:** notifikasi (dengan jumlah belum dibaca) dan menu akun (Edit Profil, Pengaturan, Keluar). Menu akun EO juga memuat Partner Kami.
- **Mobile setelah login:** bottom bar untuk 4 menu utama, sisanya di "Lainnya" (panel dari bawah). Untuk EO: Event Saya, Tersimpan, Partner Kami, Edit Profil, Pengaturan Akun, Keluar. Untuk Company: Tersimpan, Edit Profil, Pengaturan Akun, Keluar.

## State umum

Berlaku di semua halaman yang relevan, jadi tidak diulang di bawah:

- **Memuat:** skeleton untuk daftar dan kartu
- **Kosong:** penjelasan singkat + satu tombol ke langkah berikutnya
- **Gagal memuat:** pesan jelas + tombol Coba Lagi
- **Form error:** pesan di bawah field, menjelaskan cara memperbaikinya
- **Belum diverifikasi:** banner di atas halaman; aksi yang terkunci disertai alasannya

---

## Publik

### P01 Homepage
- **Acuan:** `Homepage.svg` buatan pengguna, dirapikan di frame `P01 Homepage / Desktop`. Teks, foto, warna, font, dan ikon **tidak boleh diubah**; yang dirapikan hanya layout. Landing v2 hanya alternatif dan tidak dipakai.
- **Tujuan:** pengunjung paham SponSort dan mendaftar sesuai role-nya.
- **Isi, berurutan:** navigasi; hero dengan tiga kartu contoh; Mulai Bermitra (kartu EO dan Brand); Apa Itu SponSort (4 fitur); Kenapa harus memilih SponSort (3 alasan + kartu data); Cara Kerja (4 langkah); Partner; testimoni; angka dan ajakan bergabung; footer.
- **Aksi [ASUMSI]:** Daftar Event Organizer → O01 dengan role EO terpilih · Daftar Mitra Sponsor → O01 dengan role Company terpilih · Mulai Sekarang → O01 · Masuk → P02 · Tentang Kami → Apa Itu SponSort · Fitur → Kenapa harus memilih SponSort · Partner → bagian Partner · Syarat & Ketentuan → P05 · Kebijakan Privasi → P06
- **Belum punya tujuan:** Lihat Detail Kontrak, Pelajari Lebih Lanjut, Karir, Blog, Bantuan, FAQ, Kontak, Status Sistem, Protokol Escrow, Lisensi. Tanyakan dulu sebelum dibuat HTML.
- **State:** menu terbuka di mobile (Beranda, Tentang Kami, Fitur, Partner). Frame: `P01 Homepage / Mobile` dan `P01 Homepage / Mobile / Menu terbuka`.
- **Perlu dikonfirmasi tim:**
  - Escrow, smart contract, dan pencairan dana ada di luar scope PRD. AI matching termasuk fitur masa depan.
  - Jumlah pengguna, testimoni, nama perusahaan partner, dan "didukung penuh oleh Komdigi" belum punya sumber.
  - Label "JARINGAN NASIONAL" muncul dua kali. Label fitur ke-3 dan ke-4 tampaknya tidak cocok dengan teks di bawahnya.

### P02 Masuk
- **Isi:** email, password (bisa ditampilkan), link lupa password.
- **Aksi:** Masuk → E01 atau C01 · Lupa password → P03 · Daftar → O01
- **State:** email atau password salah. Pesannya tampil sebaris dengan Lupa password, jadi form tidak bergeser.

### P03 Lupa password
- **Isi:** email.
- **Aksi:** Kirim Link · Masuk → P02 · setelah dikirim: Kembali ke Masuk → P02, Coba lagi → form P03 dengan email yang masih terisi
- **State:** email belum lengkap, link dikirim. Pesan setelah dikirim sama, baik email terdaftar maupun tidak.

### P04 Buat password baru
- **Isi:** password baru (minimal 8 karakter), konfirmasi password.
- **Aksi:** Simpan Password · Minta Link Baru → P03 (link kedaluwarsa) · Masuk → P02 (berhasil)
- **State:** password kurang panjang atau konfirmasi berbeda, link kedaluwarsa, berhasil.

### P05 Syarat & Ketentuan · P06 Kebijakan Privasi
- **Isi:** halaman teks panjang dengan daftar isi. Teks hukum final dari tim. Draf sekarang diringkas dari PRD; bagian yang belum ada sumbernya ditulis "[Diisi tim: ...]" dan halaman diberi penanda draf.
- **Aksi:** Masuk → P02 · Daftar → O01 (desktop) · daftar isi → bagian terkait
- **State:** di mobile, daftar isi bisa dibuka dan ditutup (tertutup saat halaman dibuka).

### P07 Halaman tidak ditemukan
- **Aksi:** Kembali ke Beranda → P01 · Masuk → P02 · Daftar → O01 (desktop)

---

## Onboarding

Empat langkah dengan indikator "Langkah x dari 4": Role → Akun → Info Dasar → Preferensi. O07 adalah layar hasil.

### O01 Pilih role
- **Isi:** dua pilihan (EO / Company) dengan penjelasan manfaat masing-masing.
- **Aksi:** Lanjut → O02 · Masuk → P02

### O02 Buat akun
- **Isi:** email, password, konfirmasi password, checkbox persetujuan Syarat & Ketentuan dan pemrosesan data (tidak dicentang dari awal).
- **Aksi:** Lanjut → O03 (EO) atau O04 (Company) · Kembali
- **State:** email sudah terdaftar (dengan link Masuk → P02), password kurang dari 8 karakter, konfirmasi tidak cocok. Pesan error menggantikan teks bantuan di bawah kolom, jadi form tidak bergeser.
- **Panel desktop:** informasi yang perlu disiapkan untuk langkah 3 dan 4. Isinya mengikuti role; desainnya memakai versi EO.
- **Catatan:** batas 8 karakter mengikuti aplikasi PHP.

### O03 Info dasar EO · O04 Info dasar Company
- **Isi:** nama, deskripsi, tipe organisasi (EO) atau industri (Company), kota/wilayah.
- **Aksi:** Lanjut → O05 (EO) atau O06 (Company) · Kembali
- **Panel desktop:** pratinjau profil, berubah mengikuti isian. Sama di O05 dan O06.
- **Catatan:** tidak ada field alamat lengkap. Deskripsi minimal 15 karakter, mengikuti aplikasi PHP.

### O05 Preferensi EO
- **Isi:** kategori event (min. 3), target audiens (min. 2). Pilihan berupa chip.
- **State:** penghitung "2 dari minimal 3 dipilih"; pesan error "Pilih 1 lagi" di tempat penghitung bila Selesai ditekan sebelum cukup.
- **Aksi:** Selesai → O07 · Kembali → O03

### O06 Preferensi Company
- **Isi:** sponsorship interest (min. 3), objective (min. 2). State dan aksi sama dengan O05, Kembali → O04.

### O07 Pendaftaran selesai
- **Isi:** akun menunggu verifikasi, apa yang sudah dan belum bisa dilakukan, ajakan melengkapi logo, website, media sosial, dan PIC (opsional).
- **Aksi:** Lengkapi Profil → E14 / C10 · Ke Dashboard → E01 / C01

---

## Event Organizer

### E01 Dashboard EO
- **Isi, berurutan:**
  1. Perlu ditindaklanjuti: pesan I'm Interested yang belum dibalas, request Partner Kami, proposal ±30 hari di Ditinjau.
  2. Perjalanan proposal: jumlah proposal terkirim per status saat ini (Baru, Ditinjau, Diterima, Ditolak) sebagai angka besar berwarna dengan arti singkat, dan catatan bahwa Diterima bukan kontrak.
  3. Proposal terbaru: Company, Event, tanggal kirim, tanggal dilihat, status, alasan respons.
  4. Event aktif: tanggal, kategori, kota, sisa hari, proposal per status, jumlah Event yang dibuat.
  5. Diskusi terbaru: asal percakapan (Interest atau Proposal), belum dibaca, ditutup. Tanpa cuplikan isi pesan.
  6. Company tersimpan.
  7. Lengkapi profil, disembunyikan setelah profil lengkap.
- **Di mobile:** Diskusi tampil sebelum Event aktif.
- **Aksi:** Buat Event → E03 · Cari Company → E05 · Balas, Tanyakan → E12 · Tinjau → E11 · Kirim Proposal → E08 · Lengkapi Profil → E14 · Lihat semua → E09, E02, E12, E07 · item → halaman detailnya
- **State:** `?state=akun-baru` (belum diverifikasi dan belum punya Event: banner verifikasi, langkah awal, arti status proposal). Kalau tidak ada yang perlu ditindaklanjuti, kartunya disembunyikan dan Perjalanan proposal memakai lebar penuh.

### E02 Event saya
- **Isi:** daftar Event: nama, kategori, kota, tanggal, jumlah proposal, penanda Aktif/Selesai dengan sisa harinya. Tab Semua, Aktif, Selesai.
- **Aksi:** Buat Event → E03 · buka → E04 · edit → E03 · hapus (modal konfirmasi)
- **State:** belum ada Event, modal hapus.
- **Aturan hapus [ASUMSI]:** Hapus hanya tampil untuk Event tanpa proposal dan percakapan, mengikuti aplikasi PHP. Berlaku juga di E04.

### E03 Buat/edit Event
- **Isi:** nama, kategori, kota/wilayah, tanggal mulai dan selesai, deskripsi, foto sampul Event, target audiens, kebutuhan sponsorship.
- **Aksi:** Ganti Foto · Terbitkan / Simpan Perubahan → E04 · Batal → E02
- **State:** mode buat, mode edit, tanggal selesai lebih awal dari tanggal mulai, keluar dengan perubahan belum disimpan (modal: Buang Perubahan atau Lanjut Edit).
- **Panel desktop:** pratinjau kartu Event seperti di pencarian Company, berubah mengikuti isian.
- **Catatan:** satu kategori per Event, minimal 1 target audiens. Untuk Event sehari, tanggal mulai dan selesai sama.

### E04 Detail Event (pemilik)
- **Isi:** foto sampul dan informasi Event seperti yang dilihat Company, daftar proposal dan percakapan untuk Event ini. Proposal tampil sebelum informasi Event.
- **Aksi:** Edit → E03 · Cari Company → E05 · baris proposal → E10 · baris diskusi → E12 · Hapus (modal konfirmasi, sesuai aturan hapus di E02)
- **State:** baru diterbitkan (toast, belum ada proposal dan percakapan, Hapus tersedia), sudah punya proposal atau percakapan (tanpa Hapus, dengan keterangan).

### E05 Cari Company
- **Isi:** kolom cari; filter industri, lokasi, sponsorship interest, objective; direktori per industri; kartu hasil (logo, nama, industri, kota, interest, objective, tombol simpan); jumlah hasil; urutan; paginasi.
- **Aksi:** kartu → E06 · Simpan
- **State:** sebelum mencari (direktori per industri), ada filter aktif (chip + Hapus Semua), tidak ada hasil (sarankan longgarkan filter), filter sebagai panel di mobile.
- **Catatan:** direktori industri tampil sebagai chip berisi jumlah di atas hasil. Sebelum mencari, tampilan yang sama dipakai tanpa chip filter.

### E06 Profil Company
- **Isi:** tampil seperti website profesional: foto sampul, logo, nama, industri, kota, deskripsi, galeri Kegiatan sponsorship (maks. 3 foto, disembunyikan bila kosong), interest, objective, website, media sosial, PIC (jika ditampilkan), Partner Kami.
- **Aksi:** Kirim Proposal → E08 · Simpan · Buka Percakapan → E12 (hanya jika sudah ada)
- **State:** profil minimal tanpa logo/PIC, tersimpan, Partner Kami kosong (sembunyikan bagian ini).

### E07 Saved Companies
- **Isi:** kartu Company tersimpan dan keterangan bahwa daftar ini privat.
- **Aksi:** buka → E06 · Kirim Proposal → E08 · hapus dari simpanan (dengan Urungkan)
- **State:** dihapus (toast), belum ada Company tersimpan.

### E08 Kirim proposal
- **Isi:** Company tujuan, pilih satu Event, unggah PDF, ringkasan sebelum kirim, keterangan bahwa proposal tidak bisa ditarik. Hanya Event aktif yang bisa dipilih.
- **Aksi:** Kirim Proposal → E10 · Batal → E06
- **State:** belum punya Event (arahkan ke E03), mengunggah, file salah format/terlalu besar, sudah ada proposal berjalan untuk Company dan Event yang sama (Event itu tidak bisa dipilih dan menampilkan statusnya).
- **Catatan:** jumlah dana dan pesan pengantar di aplikasi PHP tidak dipakai karena tidak ada di PRD.

### E09 Proposal terkirim
- **Isi:** tabel: Company, Event, tanggal kirim, status, sudah dilihat. Filter status dan Event. Di mobile menjadi daftar kartu. 10 proposal per halaman, terbaru di atas.
- **Aksi:** buka → E10
- **State:** filter status aktif, belum ada proposal. Proposal yang ditinjau lebih dari 30 hari menampilkan lamanya.

### E10 Detail proposal (EO)
- **Isi:** status dan linimasa (dikirim, dilihat, direspons), file, Event, Company, alasan respons jika ada.
- **Aksi:** Lihat File · Buka Diskusi → E12 · Event → E04 · Lihat Profil → E06
- **State:** Baru (belum dilihat, chat belum ada), Ditinjau, Ditinjau >30 hari, Diterima (catatan bukan kontrak + link ke E11), Ditolak (alasan, chat ditutup).
- **Catatan [ASUMSI]:** setelah ditolak, EO masih bisa membaca pesan lama (Baca Diskusi), tetapi tidak bisa membalas.

### E11 Request Partner Kami
- **Isi:** permintaan yang menunggu (Company, Event terkait, tanggal), pratinjau logo di profil Company, daftar "Sudah dijawab" (Disetujui/Ditolak).
- **Aksi:** Setujui · Tolak · Event terkait → E04 · Unggah Logo → E14 (bila belum punya logo) · Lihat Proposal → E09 (bila kosong)
- **State:** menunggu, baru disetujui (toast), EO belum punya logo, belum ada permintaan.
- **Catatan:** tidak ada di menu utama. Dibuka dari menu akun, E01, E10, dan E13; di mobile lewat Lainnya.

### E12 Discussion Room (EO)
- **Isi:** daftar percakapan; ruang chat dengan konteks Event/proposal di atasnya; keterangan enkripsi; pesan; kolom tulis.
- **Aksi:** kirim pesan · buka konteks → E04 / E10 · Lihat Profil → E06 · Cari Company → E05 (bila kosong)
- **State:** belum memilih percakapan, belum ada percakapan, pesan belum dibaca, gagal terkirim (Coba Lagi), ditutup karena proposal ditolak (kolom tulis diganti keterangan), mobile (daftar dan chat terpisah).

### E13 Notifikasi (EO)
- **Isi:** interest masuk, pesan baru, proposal dilihat/diterima/ditolak, request Partner Kami, pengingat 30 hari. Dikelompokkan per hari.
- **Aksi:** item → halaman terkait · Tandai Semua Dibaca
- **State:** ada yang belum dibaca, semua dibaca (tombol Tandai Semua Dibaca hilang), belum ada notifikasi.
- **Catatan:** notifikasi chat tidak menampilkan isi pesan, karena pesan terenkripsi.

### E14 Edit profil EO
- **Isi:** logo, foto sampul dan galeri kegiatan (opsional, maks. 3), info dasar, preferensi, media sosial, website, nama dan kontak PIC, kelengkapan profil. Setiap info tambahan punya sakelar "Tampilkan di profil"; nama dan kontak PIC memakai satu sakelar.
- **Aksi:** Ganti Logo · Ganti Foto · Tambah foto galeri · Simpan Perubahan · Batal · Pratinjau Profil (mobile: panel layar penuh; desktop: selalu tampil di kanan)
- **State:** belum lengkap (6 dari 8), logo salah format, tersimpan (8 dari 8, toast).
- **Catatan:** logo PNG, JPG, atau WEBP, maksimal 2 MB, mengikuti aplikasi PHP. Foto sampul dan galeri JPG, PNG, atau WEBP, maks. 5 MB; ini fitur baru yang belum ada di aplikasi PHP dan tidak dihitung dalam 8 informasi kelengkapan. 8 informasi: nama, tipe, kota, deskripsi, logo, media sosial, website, PIC. Aplikasi PHP menghitung 5 info opsional dan hanya punya sakelar untuk PIC.

### E15 Pengaturan akun (EO)
- **Isi:** email (tidak bisa diubah), ganti password, preferensi notifikasi, unduh data saya, hapus akun.
- **Aksi:** Ganti Password · sakelar notifikasi (langsung tersimpan) · Unduh Data · Hapus Akun (modal, minta password)
- **State:** password saat ini salah, permintaan unduh data diproses, konfirmasi hapus akun.

---

## Company

### C01 Dashboard Company
- **Isi, berurutan:**
  1. Perlu ditindaklanjuti: proposal baru yang belum dibuka, proposal ±30 hari di Ditinjau.
  2. Proposal masuk: jumlah Baru, Ditinjau, Diterima, Ditolak, dan catatan bahwa Diterima bukan kontrak.
  3. Proposal terbaru: EO, Event, tanggal Event, tanggal masuk, status, keterangan (belum dibuka, lama ditinjau, atau alasan respons).
  4. Event tersimpan: tanggal, EO, kategori, kota, sisa hari, kebutuhan sponsorship.
  5. Diskusi terbaru, sama dengan E01.
  6. Lengkapi profil, disembunyikan setelah profil lengkap.
- **Di mobile:** Diskusi tampil sebelum Event tersimpan.
- **Aksi:** Cari Event → C02 · Buka, Putuskan, baris proposal → C07 · Event → C03 · percakapan → C08 · Lengkapi Profil → C10 · Lihat semua → C06, C05, C08
- **State:** `?state=akun-baru` (belum diverifikasi dan belum ada proposal: banner verifikasi, langkah awal, arti status proposal). Kalau tidak ada yang perlu ditindaklanjuti, kartunya disembunyikan dan Proposal masuk memakai lebar penuh.
- **Catatan:** rekomendasi Event dengan persentase kecocokan ada di aplikasi PHP, tapi tidak didesain karena PRD menaruhnya di Future Features.

### C02 Cari Event
- **Isi:** kolom cari; filter kategori, lokasi, target audiens, tanggal, kebutuhan sponsorship; direktori per kategori; kartu hasil (nama, EO, kategori, kota, tanggal, audiens, kebutuhan, tombol simpan); jumlah hasil; urutan; paginasi.
- **Aksi:** kartu → C03 · Simpan
- **Direktori kategori:** baris pil di atas hasil, selalu terlihat, dengan jumlah Event sesuai filter aktif. Di mobile digeser ke samping.
- **State:** tanpa filter (semua Event), ada filter aktif (chip + Hapus Semua), tidak ada hasil (sarankan longgarkan filter), filter sebagai panel layar penuh di mobile.

### C03 Detail Event
- **Isi:** foto sampul Event, nama, kategori, kota, tanggal, deskripsi, target audiens, kebutuhan sponsorship, ringkasan EO.
- **Aksi:** I'm Interested → C08 dengan template pesan terisi · Simpan · Lihat EO → C04
- **State:** belum tertarik, percakapan sudah ada (tombol menjadi Buka Percakapan), proposal sebelumnya ditolak (I'm Interested aktif lagi), tersimpan, Event selesai (tombol menjadi Cari Event Lain → C02), akun belum diverifikasi. Yang berubah hanya kartu aksi; semua variannya ada di frame `C03 Detail Event v2 / State kartu aksi`.

### C04 Profil EO
- **Isi:** tampil seperti website profesional: foto sampul, logo, nama, tipe organisasi, kota, deskripsi, galeri Kegiatan kami (maks. 3 foto, disembunyikan bila kosong), kategori event, target audiens, website, media sosial, PIC (jika ditampilkan), daftar Event yang akan datang (tanggal, kategori, kota, sisa hari, audiens, kebutuhan).
- **Aksi:** Event → C03 · Simpan Event · link kembali → halaman asal (C03 atau C07)
- **State:** lengkap, profil minimal (tanpa kontak: bagian Kontak disembunyikan; tanpa foto: header biru, galeri disembunyikan). Tanpa Event yang akan datang, bagian Event disembunyikan.
- **Catatan:** header tidak punya tombol aksi, karena I'm Interested selalu untuk satu Event, bukan untuk EO.

### C05 Saved Events
- **Isi:** kartu Event tersimpan dan keterangan bahwa daftar ini privat.
- **Aksi:** Lihat Event → C03 · hapus dari simpanan (dengan Urungkan)
- **State:** ada Event yang sudah selesai (tanggal abu-abu, "Selesai", di urutan terakhir), dihapus (toast), belum ada Event tersimpan. Urutan lainnya dari tanggal terdekat.

### C06 Proposal masuk
- **Isi:** tabel: EO, Event, tanggal Event, tanggal masuk, status, keterangan (belum dibuka, lama ditinjau, atau alasan respons). Filter Semua, Baru, Ditinjau, Diterima, Ditolak. Di mobile menjadi daftar kartu. 10 proposal per halaman, terbaru di atas.
- **Aksi:** buka → C07 (status otomatis menjadi Ditinjau)
- **State:** filter status aktif, belum ada proposal. Proposal yang ditinjau lebih dari 30 hari memakai teks warna `app-review`.

### C07 Detail proposal (Company)
- **Isi:** status, linimasa (masuk, dibuka, keputusan), alasan jika sudah direspons, file dan pratinjau PDF per halaman, ringkasan Event dan EO, tombol respons.
- **Di mobile:** urutannya file, kartu respons, linimasa dan Event, lalu EO, supaya Company membaca file sebelum memutuskan.
- **Aksi:** Accept (modal) · Reject (modal) · Buka Diskusi → C08 · Unduh File · Lihat Event → C03 · Lihat Profil → C04
- **Modal Accept:** satu alasan, opsional; catatan bahwa Accept bukan kontrak atau pembayaran dan EO akan dimintai izin logo untuk Partner Kami.
- **Modal Reject:** satu alasan, wajib (pesan "Pilih satu alasan dulu." bila kosong); keterangan bahwa chat akan ditutup. Di kedua modal, "Lainnya" membuka kolom teks.
- **State:** Ditinjau, Ditinjau >30 hari, Diterima, Ditolak (tampilkan alasan + I'm Interested lagi), pratinjau PDF gagal. Tidak ada state Baru, karena membuka halaman ini mengubah status.
- **Catatan [ASUMSI]:** Accept dan Reject tidak bisa dibatalkan. Setelah Reject, Company masih bisa membaca pesan lama (Baca Diskusi).

### C08 Discussion Room (Company)
- Sama dengan E12, ditambah:
- **Aksi:** konteks proposal → C07 · konteks Event → C03 · Lihat Profil → C04 · Cari Event → C02 (bila kosong)
- **State I'm Interested:** percakapan baru di urutan teratas bertanda "Draf", kolom tulis sudah berisi template yang bisa diedit. EO baru diberi tahu setelah pesan dikirim. [ASUMSI] Draf hanya terlihat oleh Company.
- **State ditutup:** pesan lama tetap bisa dibaca, kolom tulis diganti keterangan dan tombol I'm Interested untuk memulai percakapan baru.
- **State pesan belum dibaca:** tampilannya sama dengan E12, tidak ada frame tersendiri.
- **Contoh template [ASUMSI]:** "Halo [Nama EO], kami dari [Nama Company] tertarik dengan [Nama Event]. Boleh kami tahu lebih lanjut tentang peluang sponsorship?"

### C09 Notifikasi (Company)
- **Isi:** proposal baru, pesan baru, hasil request Partner Kami, pengingat proposal 30 hari di Ditinjau. Selebihnya sama dengan E13.
- **Aksi:** proposal dan pengingat → C07 · pesan → C08 · hasil izin logo → C10 · Tandai Semua Dibaca
- **Teks izin logo:** "[Nama EO] mengizinkan logonya ditampilkan" atau "[Nama EO] tidak mengizinkan logonya ditampilkan".
- **Catatan:** Tandai Semua Dibaca hanya menghapus angka di lonceng. Angka di Proposal Masuk tetap ada sampai proposalnya dibuka.

### C10 Edit profil Company
- Sama dengan E14, dengan nama perusahaan, industri, sponsorship interest (min. 3), dan objective (min. 2).
- **Partner Kami:** daftar EO yang sudah mengizinkan logonya, hanya untuk dilihat. Di desktop di kolom kanan, di mobile setelah form. Disembunyikan bila belum ada.
- **State:** belum lengkap (7 dari 8, kurang PIC), logo salah format, tersimpan (8 dari 8, toast).

### C11 Pengaturan akun (Company)
- Isi, aksi, dan state sama dengan E15. Pilihan notifikasinya: proposal baru, pesan baru, izin logo, pengingat proposal.

---

## Admin (menunggu konfirmasi)

### A01 Verifikasi akun
- **Isi:** antrean akun baru, detail profil. **Aksi:** Setujui · Tolak dengan alasan

### A02 Kelola data
- **Isi:** daftar akun dan Event, pencarian. Tidak ada akses ke isi chat.

---

## Cakupan PRD

Nomor mengikuti bagian 6 PRD. "Backend" berarti tidak punya tampilan khusus.

| Kebutuhan | Halaman |
|---|---|
| 6.1.1 Pilih role | O01 |
| 6.1.2 Email dan password | O02 |
| 6.1.3 Info dasar | O03, O04 |
| 6.1.4 Preferensi minimal | O05, O06 |
| 6.1.5 Info tambahan opsional | O07, E14, C10 |
| 6.1.6 Onboarding bertahap | O01–O07 |
| 6.2.1 Profil Company | C10, E06 |
| 6.2.2 Profil EO | E14, C04 |
| 6.2.3 Profil seperti website | E06, C04 |
| 6.2.4 Kontrol info yang tampil | E14, C10 |
| 6.2.5 Logo di profil | E06, C04 |
| 6.3.1 Banyak Event | E02 |
| 6.3.2 Isi informasi Event | E03 |
| 6.3.3 Event tampil di discovery | C02, C03 |
| 6.3.4 Proposal terkait Event | E04, E08 |
| 6.4.1 Cari/filter Event | C02 |
| 6.4.2 Cari/filter Company | E05 |
| 6.4.3 Info cukup di hasil | C02, E05 |
| 6.4.4 Direktori terstruktur | C02, E05 |
| 6.5.1 Simpan Event | C02, C03, C05 |
| 6.5.2 Simpan Company | E05, E06, E07 |
| 6.5.3 Tanpa notifikasi simpan | C05, E07 |
| 6.5.4 Akses dari dashboard | C01, E01 |
| 6.6.1 I'm Interested | C03 |
| 6.6.2 Chat otomatis | C08 |
| 6.6.3 Template pesan | C08 |
| 6.6.4 Cegah interest dobel | C03 |
| 6.6.5 Notifikasi interest ke EO | E13 |
| 6.6.6 Chat terbuka/ditutup | E12, C08 |
| 6.6.7 Percakapan baru setelah Reject | C03, C07, C08 |
| 6.7.1 Kirim proposal | E08 |
| 6.7.2 Unggah file | E08 |
| 6.7.3 Status NEW | C06, E09 |
| 6.7.4 Otomatis IN_REVIEW | C06, C07 |
| 6.7.5 Accept | C07 |
| 6.7.6 Reject | C07 |
| 6.7.7 Alasan terstruktur | C07, E10 |
| 6.7.8 Status di dashboard | C01, E01 |
| 6.8.1 Discussion Room | E12, C08 |
| 6.8.2 Enkripsi end-to-end | Backend; keterangan di E12, C08 |
| 6.8.3 Admin tidak bisa membaca | Backend; A02 |
| 6.8.4 Hanya peserta | Backend |
| 6.8.5 Notifikasi pesan | E13, C09 |
| 6.9.1 Request ke EO | E11, E13 |
| 6.9.2 Setujui/tolak | E11 |
| 6.9.3 Logo tampil | E06 |
| 6.9.4 Partner Kami sederhana | E06 |
| 6.9.5 Accept bukan kontrak | C07, E10 |
| 6.10.1 Dashboard Company | C01 |
| 6.10.2 Dashboard EO | E01 |
| 6.10.3 Indikator dilihat | E01, E09, E10 |
| 6.10.4 Pengingat ±30 hari | C01, E01, E10, E13, C09 |
