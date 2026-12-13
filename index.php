<?php
// Landing page publik SponSort beserta ringkasan statistik dan event pilihan.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = current_user();
$flash = function_exists('get_flash') ? get_flash() : null;
$ctaHref = $user ? role_workspace_url($user['role']) : 'register.php';
$eoHref = $user ? role_workspace_url($user['role']) : 'register.php?role=EO';
$companyHref = $user ? role_workspace_url($user['role']) : 'register.php?role=COMPANY';
$loginHref = $user ? role_workspace_url($user['role']) : 'login.php';
$loginLabel = $user ? 'Workspace' : 'Masuk';

$homeStats = db_fetch_one(
  'SELECT
     (SELECT COUNT(*) FROM user_account WHERE role = "EO" AND verification_status = "VERIFIED" AND is_active = 1) AS eo_count,
     (SELECT COUNT(*) FROM user_account WHERE role = "COMPANY" AND verification_status = "VERIFIED" AND is_active = 1) AS company_count,
     (SELECT COUNT(*) FROM v_event_discovery WHERE event_status = "PUBLISHED" AND eo_verification_status = "VERIFIED") AS event_count,
     (SELECT COALESCE(SUM(estimated_attendees), 0) FROM v_event_discovery WHERE event_status = "PUBLISHED" AND eo_verification_status = "VERIFIED") AS attendee_total,
     (SELECT COUNT(DISTINCT location) FROM v_event_discovery WHERE event_status = "PUBLISHED" AND eo_verification_status = "VERIFIED") AS city_count,
     (SELECT COUNT(*) FROM proposal WHERE status = "ACCEPTED") AS accepted_count,
     (SELECT COALESCE(SUM(requested_amount), 0) FROM proposal WHERE status = "ACCEPTED") AS accepted_funding'
) ?? [];
$stat = fn(string $key): string => number_format((int)($homeStats[$key] ?? 0), 0, ',', '.');

$featuredEvents = db_fetch_all(
  'SELECT event_id, name, eo_name, location, description, sponsorship_mode, funding_target, sdg_goal
   FROM v_event_discovery
   WHERE event_status = "PUBLISHED" AND eo_verification_status = "VERIFIED"
   ORDER BY event_id ASC
   LIMIT 6'
);

function ms(string $name, string $class = ''): string
{
  return '<span class="ms ' . $class . '" aria-hidden="true">' . $name . '</span>';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#081F5C">
  <title>SponSort - Platform Pencarian &amp; Pengajuan Sponsorship</title>
  <meta name="description" content="Platform pencarian dan pengajuan sponsorship untuk Event Organizer dan Perusahaan sponsor di Indonesia.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=block" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/landing.css">
</head>

<body>
  <a class="skip-link" href="#konten">Langsung ke konten</a>

  <?php if ($flash): ?>
    <div class="toast-stack" id="flashToastStack" aria-live="polite">
      <div class="toast toast-<?= e($flash['type']) ?>" role="status">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
      </div>
    </div>
  <?php endif; ?>

  <header class="nav" id="beranda">
    <div class="nav-inner">
      <a class="logo" href="index.php" aria-label="SponSort, beranda">
        <span class="logo-mark"><?= ms('all_inclusive') ?></span>
        <span>Spon<span class="logo-soft">Sort</span></span>
      </a>
      <nav class="nav-links" aria-label="Navigasi utama">
        <a href="#beranda" aria-current="page">Beranda</a>
        <a href="#tentang">Tentang Kami</a>
        <a href="#fitur">Fitur</a>
        <a href="#partner">Partner</a>
        <a href="#event-aktif">Event</a>
      </nav>
      <div class="nav-cta">
        <a class="btn btn-primary btn-nav" href="<?= e($loginHref) ?>"><?= e($loginLabel) ?></a>
        <button class="nav-burger" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="mnav">
          <?= ms('menu') ?>
        </button>
      </div>
    </div>
    <nav class="nav-mobile" id="mnav" aria-label="Navigasi mobile" hidden>
      <a href="#beranda" aria-current="page">Beranda</a>
      <a href="#tentang">Tentang Kami</a>
      <a href="#fitur">Fitur</a>
      <a href="#partner">Partner</a>
      <a href="#event-aktif">Event</a>
    </nav>
  </header>

  <main id="konten">

    <section class="hero">
      <img class="hero-bg" src="assets/asset-image/home/home-hero.webp" alt="" width="512" height="288">
      <div class="wrap hero-inner">
        <h1>Cari Dana Event atau Cari Kemitraan? <span class="grad">Wujudkan di Sini!</span></h1>
        <p class="lead">Platform satu pintu bagi Event Organizer untuk mengajukan proposal sponsorship secara terstruktur, sekaligus ruang bagi Perusahaan sponsor untuk menemukan event yang relevan.</p>
        <ul class="proof" aria-label="Ringkasan platform">
          <li><?= ms('confirmation_number') ?><?= $stat('eo_count') ?> EO Terverifikasi</li>
          <li><?= ms('verified') ?><?= $stat('company_count') ?> Company Sponsor</li>
        </ul>

        <div class="hero-cards" aria-hidden="true">
          <div class="hcard hcard-a">
            <div class="hcard-top">
              <img src="assets/asset-image/home/home-avatar.webp" alt="" width="40" height="40" class="hcard-avatar">
              <div><b>Nusantara Summit 2027</b><span>Northstar Collective</span></div>
              <?= ms('bolt', 'blue') ?>
            </div>
            <div class="hcard-line"><span>Target Dana</span><b class="blue">IDR 150.000.000</b></div>
            <div class="hcard-line"><span>Status Event</span><b>Dipublikasikan</b></div>
            <div class="hcard-foot"><span class="matched">Skor Cocok<br>Rule-Based</span><span class="blue">SDG 8<br>Ekonomi Kreatif</span></div>
          </div>

          <div class="hcard hcard-b">
            <span class="escrow">Status Proposal</span>
            <span class="mono-label">Alur Peninjauan</span>
            <b class="big">NEW &rarr; ACCEPTED</b>
            <div class="inner">
              <div class="hcard-line plain"><span>Company Tujuan</span><b>Verdant Labs</b></div>
              <div class="hcard-line plain"><span>Dokumen</span><span class="tier">Proposal PDF</span></div>
              <div class="bar"><span style="width:66%"></span></div>
              <small>Tahap: Baru, Ditinjau, lalu Diputuskan</small>
            </div>
            <span class="fake-btn">Pratinjau Alur Proposal</span>
          </div>

          <div class="hcard hcard-c">
            <div class="hcard-row"><span class="mono-label">Target Peserta Aktif</span><?= ms('trending_up', 'blue') ?></div>
            <b class="mid"><?= $stat('attendee_total') ?></b>
            <span class="muted">Total estimasi peserta dari <?= $stat('event_count') ?> Event</span>
            <div class="dots"><span>EO</span><span>CM</span><span>AD</span><span>SDG</span></div>
            <span class="muted">Diskusi terenkripsi AES-256-GCM</span>
          </div>
        </div>
      </div>
    </section>

    <section class="section" aria-labelledby="judulBermitra">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulBermitra">Mulai Bermitra dengan <span class="grad">SponSort</span></h2>
          <p>Temukan peluang kolaborasi, bangun kemitraan, dan jalankan event yang lebih terukur.</p>
        </div>
        <div class="role-grid">
          <article class="role-card">
            <img src="assets/asset-image/home/home-eo.webp" alt="Penyelenggara event berdiskusi dengan calon sponsor" width="512" height="286" loading="lazy">
            <div class="role-body">
              <span class="chip">Untuk Event Organizer</span>
              <h3>Temukan sponsor untuk event Anda</h3>
              <p>Daftar, publikasikan detail event Anda, lalu kirim proposal PDF ke Company sponsor yang terverifikasi sesuai kategori dan lokasi.</p>
              <a class="btn btn-white" href="<?= e($eoHref) ?>">Daftar Event Organizer</a>
            </div>
          </article>
          <article class="role-card">
            <img src="assets/asset-image/home/home-brand.webp" alt="Tim brand meninjau data audiens di ruang rapat" width="512" height="286" loading="lazy">
            <div class="role-body">
              <span class="chip">Untuk Brand &amp; Perusahaan</span>
              <h3>Temukan event yang tepat untuk Brand Anda</h3>
              <p>Telusuri event berdasarkan minat, kota, dan fokus SDG, lalu tinjau proposal masuk beserta riwayat diskusinya dalam satu tempat.</p>
              <a class="btn btn-white" href="<?= e($companyHref) ?>">Daftar Mitra Sponsor</a>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section class="about" id="tentang" aria-labelledby="judulApa">
      <div class="about-photo">
        <img src="assets/asset-image/home/home-city.webp" alt="" width="512" height="286" loading="lazy">
        <h2 id="judulApa">Apa Itu SponSort?</h2>
      </div>
      <div class="wrap">
        <ul class="feature-grid" id="fitur">
          <?php
          $features = [
            ['description', 'Proposal Digital PDF', 'Unggah proposal PDF hingga 5 MB, pantau status NEW, IN_REVIEW, hingga keputusan ACCEPTED atau REJECTED dengan alasan yang jelas.'],
            ['public', 'Pencarian Dua Arah', 'EO mencari dan menyimpan Company yang relevan secara privat, sementara Company menelusuri Event terpublikasi per kota dan SDG.'],
            ['person_pin_circle', 'Rekomendasi Transparan', 'Skor kecocokan dihitung dari kesamaan kota, kategori Event yang sesuai minat sponsor, dan target audiens.'],
            ['verified_user', 'Verifikasi & Diskusi Privat', 'Setiap akun diverifikasi Admin, file proposal hanya bisa diakses pihak terkait, dan pesan Diskusi dienkripsi AES-256-GCM.'],
          ];
          foreach ($features as [$ic, $title, $text]): ?>
            <li class="feature">
              <span class="hex"><?= ms($ic) ?><b><?= e($title) ?></b></span>
              <p><?= e($text) ?></p>
              <a href="#cara-kerja">Lihat alur kerja <?= ms('chevron_right') ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="section" id="kenapa" aria-labelledby="judulKenapa">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulKenapa">Kenapa memilih <span class="blue-text">SponSort</span>?</h2>
          <p>Dirancang agar proses pengajuan dan peninjauan sponsorship antara EO dan Company berjalan rapi dari awal hingga kesepakatan.</p>
        </div>
        <div class="why-grid">
          <ol class="why-list">
            <li><span class="n">1</span>
              <div>
                <h3>Registrasi EO dan Company dalam 3 Langkah</h3>
                <p>Lengkapi profil organisasi dan preferensi minat sejak awal agar rekomendasi Event maupun Company langsung relevan.</p>
              </div>
            </li>
            <li><span class="n">2</span>
              <div>
                <h3>Publikasi Event Setelah Verifikasi</h3>
                <p>Setelah akun diverifikasi Admin, EO dapat mempublikasikan Event atau menyimpannya terlebih dahulu sebagai draf.</p>
              </div>
            </li>
            <li><span class="n">3</span>
              <div>
                <h3>Proposal &amp; Ruang Diskusi Terpadu</h3>
                <p>Company bisa langsung menyatakan ketertarikan atau meninjau proposal PDF, lalu berdiskusi langsung di ruang Diskusi terenkripsi.</p>
              </div>
            </li>
          </ol>
          <div class="data-card" aria-label="Ringkasan aktivitas sponsorship di database">
            <div class="data-top"><span class="live"><i></i>Ringkasan Database Aktif</span><span class="chip-sky">Data Lokal</span></div>
            <div class="data-stats">
              <div><?= ms('calendar_month') ?><span>Event Aktif</span><b><?= $stat('event_count') ?></b></div>
              <div><?= ms('shield') ?><span>Sponsor</span><b><?= $stat('company_count') ?></b></div>
              <div><?= ms('paid') ?><span>Disetujui</span><b><?= $stat('accepted_count') ?></b></div>
            </div>
            <div class="data-row"><span>Total Nilai Proposal ACCEPTED</span><b><?= e(format_rupiah($homeStats['accepted_funding'] ?? 0)) ?></b></div>
            <div class="bars" aria-hidden="true">
              <?php foreach ([['Jan', 30], ['Feb', 45], ['Mar', 35], ['Apr', 58], ['Mei', 55], ['Jun', 72], ['Jul', 92]] as $i => [$m, $h]): ?>
                <div class="bar-col<?= $i === 6 ? ' peak' : '' ?>"><span style="height:<?= $h ?>%"></span><small><?= $m ?></small></div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="section" id="cara-kerja" aria-labelledby="judulCara">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulCara">Cara <span class="grad">Kerja SponSort</span></h2>
          <p>Alur kerja dari pendaftaran akun hingga kesepakatan sponsorship dalam 4 tahap.</p>
        </div>
        <ol class="timeline">
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 01</span>
              <h3>Daftar &amp; Verifikasi Akun</h3>
              <p>Buat akun sebagai Event Organizer atau Company sponsor dalam 3 langkah, lalu tunggu persetujuan verifikasi dari Admin SponSort.</p>
            </div>
            <span class="step-n" aria-hidden="true">01</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win"><i class="r"></i><i class="y"></i><i class="g"></i><span class="l w60"></span><span class="l w90"></span><span class="box"><span class="l w70"></span><span class="l w90"></span></span></div>
            </div>
          </li>
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 02</span>
              <h3>Posting Event</h3>
              <p>Isi detail acara, target dana, estimasi peserta, kategori, target audiens, serta label SDG agar mudah ditemukan oleh sponsor.</p>
            </div>
            <span class="step-n" aria-hidden="true">02</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win">
                <div class="win-head"><b>Form Publikasi Event</b><i class="g"></i></div><span class="inp">Nama Event: LokaHack Bandung 2027</span>
                <div class="two"><span class="inp">Estimasi: 800 Peserta</span><span class="inp">Kota: Bandung</span></div>
              </div>
            </div>
          </li>
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 03</span>
              <h3>Kirim Proposal &amp; Diskusi</h3>
              <p>Kirim proposal PDF ke sponsor yang cocok, atau terima ajakan diskusi dari sponsor yang tertarik pada Event Anda di ruang Diskusi.</p>
            </div>
            <span class="step-n" aria-hidden="true">03</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win">
                <div class="win-head"><b>Proposal Terkirim</b><span class="mono-g">IN_REVIEW</span></div>
                <div class="offer">
                  <div><b>Verdant Labs</b><small>Proposal PDF &middot; IDR 45.000.000</small></div><span class="mini-btn">Diskusi</span>
                </div>
              </div>
            </div>
          </li>
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 04</span>
              <h3>Kesepakatan &amp; Partner Kami</h3>
              <p>Setelah proposal disetujui, ruang Diskusi tetap aktif dan EO dapat menyetujui penampilan logo pada bagian Partner Kami milik sponsor.</p>
            </div>
            <span class="step-n" aria-hidden="true">04</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win center"><span class="ok"><?= ms('check_circle') ?></span><b>Proposal Diterima</b><small>Diskusi tetap terbuka dan izin tampil logo Partner Kami tersedia.</small></div>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <section class="section partner" id="partner" aria-labelledby="judulPartner">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulPartner">Contoh <span class="grad">Mitra Sponsor</span></h2>
          <p>Ilustrasi profil Company sponsor dari data demo SponSort (seluruh nama perusahaan berikut merupakan data contoh fiktif).</p>
        </div>
        <div class="orbit" role="img" aria-label="Contoh mitra sponsor data demo: Verdant Labs, Lentera Media, Aurora Creative, Soluna Foods, Kirana Finance, Tala Finance, Bumi Lestari, Orbit Digital, Pijar Energi, dan Nira Beverage">
          <span class="ring r1"></span><span class="ring r2"></span><span class="ring r3"></span><span class="ring r4"></span>
          <?php
          $partners = [
            ['Verdant', 'Labs', 'p-1'],
            ['Lentera', 'Media', 'p-2'],
            ['Aurora', 'Creative', 'p-3'],
            ['Soluna', 'Foods', 'p-4'],
            ['Kirana', 'Finance', 'p-5'],
            ['Tala', 'Finance', 'p-6'],
            ['Bumi', 'Lestari', 'p-7'],
            ['Orbit', 'Digital', 'p-8'],
            ['Pijar', 'Energi', 'p-9'],
            ['Nira', 'Beverage', 'p-10'],
          ];
          foreach ($partners as [$n, $s, $cls]): ?>
            <span class="orb <?= $cls ?>"><b><?= e($n) ?></b><?php if ($s): ?><small><?= e($s) ?></small><?php endif; ?></span>
          <?php endforeach; ?>
          <span class="hub"><span class="hub-mark"><?= ms('all_inclusive') ?></span><span class="hub-label">Spon<span class="blue-text">Sort</span> Hub</span></span>
        </div>
      </div>
    </section>

    <section class="section" id="event-aktif" aria-labelledby="judulEventAktif">
      <div class="wrap testi-grid">
        <div class="testi-intro">
          <h2 id="judulEventAktif">Event Terbuka untuk Sponsor</h2>
          <p>Daftar event berstatus dipublikasikan yang langsung diambil dari basis data SponSort. Masuk sebagai Company untuk melihat detail lengkap atau menyimpan ke daftar privat.</p>
          <div class="testi-stats">
            <div><b><?= $stat('event_count') ?></b><span>Event Aktif</span></div>
            <div><b><?= $stat('attendee_total') ?></b><span>Target Peserta Event</span></div>
          </div>
        </div>
        <div class="testi-cards">
          <?php if (empty($featuredEvents)): ?>
            <div class="tcard">
              <div class="who">
                <span class="tav tav-navy" aria-hidden="true">SP</span>
                <div><b>Belum ada Event aktif</b><span>Data kosong</span></div>
              </div>
              <p class="event-desc">Event yang dipublikasikan oleh EO terverifikasi akan tampil otomatis di bagian ini.</p>
              <p class="tags">SponSort</p>
            </div>
          <?php else: ?>
            <?php
            $avatarTones = ['navy', 'navy2', 'mid', 'pale', 'sky', 'navy'];
            foreach ($featuredEvents as $idx => $ev):
              $tone = $avatarTones[$idx % count($avatarTones)];
              $sdgShort = explode(':', (string)$ev['sdg_goal'])[0];
              $modeLabel = ($ev['sponsorship_mode'] ?? '') === 'SINGLE' ? 'Sponsor Tunggal' : 'Multi Sponsor';
            ?>
              <article class="tcard">
                <div class="who">
                  <span class="tav tav-<?= $tone ?>" aria-hidden="true"><?= e(initials($ev['eo_name'])) ?></span>
                  <div><b><?= e($ev['name']) ?></b><span><?= e($ev['eo_name']) ?> &middot; <?= e($ev['location']) ?></span></div>
                </div>
                <p class="event-desc"><?= e(mb_strimwidth((string)$ev['description'], 0, 145, '...')) ?></p>
                <p class="tags"><?= e($sdgShort) ?> &middot; <?= e($modeLabel) ?> &middot; <?= e(format_rupiah($ev['funding_target'])) ?></p>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="section final-sec" aria-labelledby="judulGabung">
      <div class="wrap">
        <div class="final">
          <dl class="final-stats">
            <div>
              <dt>EO Terverifikasi</dt>
              <dd><?= $stat('eo_count') ?></dd>
            </div>
            <div>
              <dt>Company Sponsor</dt>
              <dd><?= $stat('company_count') ?></dd>
            </div>
            <div>
              <dt>Proposal Disetujui</dt>
              <dd><?= $stat('accepted_count') ?></dd>
            </div>
            <div>
              <dt>Kota Event</dt>
              <dd><?= $stat('city_count') ?></dd>
            </div>
          </dl>
          <h2 id="judulGabung">Bergabung dengan komunitas sponsorship SponSort</h2>
          <p>Pertemukan ide acara Anda dengan perusahaan sponsor yang relevan.</p>
          <a class="btn btn-primary btn-block" href="<?= e($ctaHref) ?>"><?= $user ? 'Masuk ke Workspace' : 'Mulai Sekarang' ?></a>
        </div>
      </div>
    </section>

  </main>

  <footer class="foot">
    <div class="foot-inner">
      <div class="foot-grid">
        <div class="foot-brand">
          <a class="logo logo-light" href="index.php" aria-label="SponSort, beranda"><span class="logo-mark"><?= ms('all_inclusive') ?></span><span>SponSort</span></a>
          <p>Menghubungkan Event Organizer dan Company sponsor secara terstruktur, dari pencarian dan proposal hingga Diskusi, dalam satu platform.</p>
        </div>
        <nav aria-labelledby="fPlatform">
          <h3 id="fPlatform">Platform</h3>
          <ul>
            <li><a href="#tentang">Tentang Kami</a></li>
            <li><a href="#fitur">Fitur Utama</a></li>
            <li><a href="#cara-kerja">Cara Kerja</a></li>
            <li><a href="#partner">Contoh Mitra</a></li>
          </ul>
        </nav>
        <nav aria-labelledby="fAkses">
          <h3 id="fAkses">Mulai Cepat</h3>
          <ul>
            <li><a href="register.php?role=EO">Daftar Event Organizer</a></li>
            <li><a href="register.php?role=COMPANY">Daftar Company Sponsor</a></li>
            <li><a href="login.php">Masuk Akun</a></li>
            <li><a href="#event-aktif">Event Aktif</a></li>
          </ul>
        </nav>
        <nav aria-labelledby="fDampak">
          <h3 id="fDampak">Dampak</h3>
          <ul>
            <li><a href="sdg.php">Dampak SDG 8 &amp; 17</a></li>
            <li><a href="#kenapa">Keunggulan Alur</a></li>
          </ul>
        </nav>
      </div>
      <div class="foot-bottom"><span>&copy; 2026 SponSort</span><span>Mendukung SDG 8: Decent Work and Economic Growth.</span></div>
    </div>
  </footer>

  <script>
// Toggle menu navigasi mobile dan auto-tutup notifikasi toast.
    (() => {
      const btn = document.querySelector('.nav-burger');
      const menu = document.getElementById('mnav');
      if (!btn || !menu) return;
      const icon = btn.querySelector('.ms');
      const setOpen = (open) => {
        menu.hidden = !open;
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        if (icon) icon.textContent = open ? 'close' : 'menu';
      };
      btn.addEventListener('click', () => setOpen(menu.hidden));
      menu.addEventListener('click', (e) => {
        if (e.target.closest('a')) setOpen(false);
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !menu.hidden) {
          setOpen(false);
          btn.focus();
        }
      });
      const stack = document.getElementById('flashToastStack');
      if (stack) {
        setTimeout(() => {
          stack.querySelectorAll('.toast-success, .toast-info').forEach((t) => t.remove());
        }, 5500);
      }
    })();
  </script>
</body>

</html>
