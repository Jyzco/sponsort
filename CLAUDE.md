# CLAUDE.md — Sponsort UI

Proyek ini membuat **seluruh halaman UI Sponsort dalam HTML statis**, berdasarkan desain di pen.dev.
Tidak ada backend, database, login sungguhan, atau enkripsi sungguhan.

## Baca sebelum bekerja

- `PRODUCT.md` — alur, aturan bisnis, scope
- `PAGES.md` — daftar halaman, isi, link, dan state
- `DESIGN.md` — token, komponen, aksesibilitas, gaya bahasa
- `design-reference/` — gambar acuan; cara memakainya ada di bagian Referensi `DESIGN.md`

Urutan acuan bila bertentangan: **PRD** untuk perilaku, **desain pen.dev yang sudah disetujui** untuk tampilan, lalu file .md. Beri tahu pengguna tentang perbedaannya; jangan diam-diam memilih.

## Teknologi

- HTML5, CSS biasa dengan custom properties, dan JavaScript biasa. Tanpa framework dan build step.
- Font Outfit dari Google Fonts, kecuali homepage (P01) yang memakai Plus Jakarta Sans. Ikon Lucide sebagai SVG inline; homepage memakai Material Symbols sesuai desainnya.
- Cek dokumentasi terbaru lewat Context7 bila memakai API browser atau library yang belum pasti.

## Struktur

Semua file di bawah berada di folder `ui/`, terpisah dari aplikasi PHP. `index.html` di folder utama bisa bentrok dengan `index.php`.

```
index.html, masuk.html, ...    halaman publik
daftar/  eo/  company/         halaman per alur
admin/                         hanya setelah dikonfirmasi tim
assets/css/tokens.css          variabel dari DESIGN.md
assets/css/base.css            reset, tipografi, fokus
assets/css/components.css      komponen bersama
assets/css/pages/<id>.css      hanya bila halaman butuh gaya khusus
assets/js/main.js              menu, modal, chip, toast
assets/img/
```

Nama file mengikuti kolom File di `PAGES.md`, dihitung dari `ui/`. Pakai path relatif supaya halaman bisa dibuka langsung dari folder.

## Aplikasi PHP yang sudah ada

Folder SPONSORT juga berisi aplikasi PHP (`index.php`, `eo.php`, `views/`, `assets/css/style.css`, dan lainnya). Jangan ubah, timpa, atau hapus file itu tanpa diminta. Pakai sebagai acuan data dan istilah.

## Aturan

- Pakai token (`var(--app-blue)`), jangan menulis warna langsung di luar `tokens.css`.
- Pakai ulang class di `components.css` sebelum membuat yang baru.
- HTML semantik: satu `h1`, landmark (`header`, `nav`, `main`, `footer`), `label` untuk setiap input, `<button>` untuk aksi, `<a>` untuk pindah halaman.
- Menu halaman aktif memakai `aria-current="page"`.
- Modal memakai `<dialog>` dengan `showModal()`. Fokus kembali ke tombol pemicu setelah ditutup.
- CSS mobile-first, breakpoint 768px dan 1200px.
- `<html lang="id">` dan `<title>` unik di setiap halaman.
- Semua link mengarah ke file yang ada atau terdaftar di `PAGES.md`. Jangan pakai `href="#"`.
- State selain default dibuka lewat query, misalnya `company/event-detail.html?state=percakapan-ada`.
- Data contoh fiktif dan konsisten antarhalaman.
- Jangan menambah halaman atau fitur di luar `PAGES.md` tanpa bertanya.

## Dari pen.dev ke HTML

1. Desain ada di dokumen pen.dev bernama `Sponsort`, di luar folder ini. File `.pen` hanya dibaca lewat tool pen.dev, bukan sebagai teks. Pakai frame bertanda v2.
2. Samakan variabel pen.dev dengan `tokens.css`.
3. Buat komponen bersama dulu, lalu halaman sesuai prioritas di `PAGES.md`.
4. Hasil Export HTML dari pen.dev hanya acuan. Rapikan menjadi HTML semantik, responsif, dan memakai komponen bersama.

## Selesai berarti

- [ ] Isi, aksi, dan state sesuai entri di `PAGES.md`
- [ ] Cocok dengan desain pada lebar 390 dan 1440, dan tidak rusak pada 320 dan 834
- [ ] Tidak ada scroll horizontal pada halaman
- [ ] Bisa dipakai dengan keyboard, fokus terlihat
- [ ] Tidak ada error di console atau link rusak
