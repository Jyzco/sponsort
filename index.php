<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = current_user();
$flash = function_exists('get_flash') ? get_flash() : null;
$ctaHref = $user ? role_workspace_url($user['role']) : 'register.php';
$eoHref = $user ? role_workspace_url($user['role']) : 'register.php?role=EO';
$companyHref = $user ? role_workspace_url($user['role']) : 'register.php?role=COMPANY';
$loginHref = $user ? role_workspace_url($user['role']) : 'login.php';
$loginLabel = $user ? 'Workspace' : 'Masuk';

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
  <title>SponSort — Cari Dana Event atau Cari Kemitraan</title>
  <meta name="description" content="Solusi satu pintu bagi Penyelenggara Acara untuk mendapatkan sponsor, dan bagi Perusahaan untuk mempromosikan brand di ribuan event.">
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
    </nav>
  </header>

  <main id="konten">

    <section class="hero">
      <img class="hero-bg" src="assets/asset-image/home/home-hero.webp" alt="" width="512" height="288">
      <div class="wrap hero-inner">
        <h1>Cari Dana Event atau Cari Kemitraan? <span class="grad">Wujudkan di Sini!</span></h1>
        <p class="lead">Solusi satu pintu bagi Penyelenggara Acara untuk mendapatkan sponsor tanpa ribet, sekaligus akses eksklusif bagi Perusahaan untuk mempromosikan brand di ribuan event berkualitas.</p>
        <ul class="proof" aria-label="Pencapaian">
          <li><?= ms('confirmation_number') ?>1.000+ EO Terdaftar</li>
          <li><?= ms('verified') ?>500+ Sponsor Aktif</li>
        </ul>

        <div class="hero-cards" aria-hidden="true">
          <div class="hcard hcard-a">
            <div class="hcard-top">
              <img src="assets/asset-image/home/home-avatar.webp" alt="" width="40" height="40" class="hcard-avatar">
              <div><b>Jakarta Tech Summit</b><span>Organized by Nexa Labs</span></div>
              <?= ms('bolt', 'blue') ?>
            </div>
            <div class="hcard-line"><span>Target Dana</span><b class="blue">IDR 350.000.000</b></div>
            <div class="hcard-line"><span>Terkumpul</span><b>85% (IDR 297.5M)</b></div>
            <div class="hcard-foot"><span class="matched">Matched<br>Confirmed</span><span class="blue">4 Brand<br>Bergabung</span></div>
          </div>

          <div class="hcard hcard-b">
            <span class="escrow">Proposal Terverifikasi</span>
            <span class="mono-label">Nominal Pengajuan Disetujui</span>
            <b class="big">IDR 75.000.000</b>
            <div class="inner">
              <div class="hcard-line plain"><span>Mitra Brand</span><b>Verdant Labs</b></div>
              <div class="hcard-line plain"><span>Status Proposal</span><span class="tier">ACCEPTED</span></div>
              <div class="bar"><span style="width:100%"></span></div>
              <small>Diskusi aktif &amp; izin Partner Kami</small>
            </div>
            <span class="fake-btn">Lihat Detail Proposal</span>
          </div>

          <div class="hcard hcard-c">
            <div class="hcard-row"><span class="mono-label">Brand Engagement</span><?= ms('trending_up', 'blue') ?></div>
            <b class="mid">+184.2K</b>
            <span class="muted">Total Audiens Terpapar</span>
            <div class="dots"><span>A</span><span>B</span><span>C</span><span>+12</span></div>
            <span class="muted">15 Brand Terkoneksi Minggu Ini</span>
          </div>
        </div>
      </div>
    </section>

    <section class="section" aria-labelledby="judulBermitra">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulBermitra">Mulai Bermitra dengan <span class="grad">SponSort</span></h2>
          <p>Temukan peluang kolaborasi, bangun kemitraan, dan wujudkan event yang lebih berdampak.</p>
        </div>
        <div class="role-grid">
          <article class="role-card">
            <img src="assets/asset-image/home/home-eo.webp" alt="Penyelenggara event berdiskusi dengan calon sponsor" width="512" height="286" loading="lazy">
            <div class="role-body">
              <span class="chip">Untuk Event Organizer</span>
              <h3>Temukan sponsor untuk event anda</h3>
              <p>Daftar dan temukan brand sponsor terbaik untuk event Anda dengan sistem matching terverifikasi dan kalkulasi ROI transparan.</p>
              <a class="btn btn-white" href="<?= e($eoHref) ?>">Daftar Event Organizer</a>
            </div>
          </article>
          <article class="role-card">
            <img src="assets/asset-image/home/home-brand.webp" alt="Tim brand meninjau data audiens di ruang rapat" width="512" height="286" loading="lazy">
            <div class="role-body">
              <span class="chip">Untuk Brand &amp; Perusahaan</span>
              <h3>Temukan event yang tepat untuk Brand Anda</h3>
              <p>Daftarkan brand Anda sebagai mitra sponsor terpercaya dan kurasi proposal berkualitas tinggi sesuai target audiens yang relevan.</p>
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
            ['description', 'Manajemen Proposal PDF', 'Unggah proposal PDF hingga 5 MB, pantau status NEW, IN REVIEW, hingga keputusan ACCEPTED atau REJECTED secara terstruktur.'],
            ['public', 'Discovery Dua Arah', 'EO dapat mencari dan menyimpan daftar Company relevan, sementara Company menelusuri event terpublikasi berdasarkan lokasi dan SDG.'],
            ['person_pin_circle', 'Rekomendasi Relevansi', 'Skor kecocokan berbasis aturan (Rule-Based Recommendation) yang menghitung kesamaan kota, kategori event, minat sponsor, dan audiens.'],
            ['verified_user', 'Verifikasi & Diskusi Privat', 'Setiap akun diverifikasi Admin, proposal privat dilindungi otorisasi, dan Discussion Room menggunakan enkripsi AES-256-GCM.'],
          ];
          foreach ($features as [$ic, $title, $text]): ?>
            <li class="feature">
              <span class="hex"><?= ms($ic) ?><b><?= e($title) ?></b></span>
              <p><?= e($text) ?></p>
              <a href="#cara-kerja">Pelajari Lebih Lanjut <?= ms('chevron_right') ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="section" id="kenapa" aria-labelledby="judulKenapa">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulKenapa">Kenapa harus memilih <span class="blue-text">SponSort</span>?</h2>
          <p>Nikmati pengalaman sponsorship yang lengkap dengan fitur-fitur canggih yang kami sediakan.</p>
        </div>
        <div class="why-grid">
          <ol class="why-list">
            <li><span class="n">1</span>
              <div>
                <h3>Daftar Gratis Event Organizer Kamu</h3>
                <p>Daftar akun gratis di SponSort. Tidak ada biaya untuk memposting profil komunitas maupun draft proposal event acara Anda.</p>
              </div>
            </li>
            <li><span class="n">2</span>
              <div>
                <h3>Posting Acara Kamu</h3>
                <p>Buat profil Anda di SponSort dan posting acara pertama Anda di Daftar Event. Tim kami akan meninjaunya dan menerbitkannya setelah disetujui.</p>
              </div>
            </li>
            <li><span class="n">3</span>
              <div>
                <h3>Komunikasi dengan Sponsor</h3>
                <p>Saat sponsor menemukan acara Anda, mereka dapat langsung terhubung dengan Anda melalui platform. Dari sana, Anda dapat mendiskusikan penawaran acara dan sponsor.</p>
              </div>
            </li>
          </ol>
          <div class="data-card" aria-label="Contoh data pertumbuhan sponsorship">
            <div class="data-top"><span class="live"><i></i>Real-time Sponsorship Growth</span><span class="chip-sky">Q2 Live Data</span></div>
            <div class="data-stats">
              <div><?= ms('calendar_month') ?><span>Active Events</span><b>128</b></div>
              <div><?= ms('shield') ?><span>Sponsors</span><b>42</b></div>
              <div><?= ms('paid') ?><span>Total Value</span><b>IDR 2.5M</b></div>
            </div>
            <div class="data-row"><span>Monthly Allocation Volume</span><b>+34.8% vs last month</b></div>
            <div class="bars" aria-hidden="true">
              <?php foreach ([['Jan', 30], ['Feb', 45], ['Mar', 35], ['Apr', 58], ['Mei', 55], ['Jun', 72], ['Jul (Peak)', 92]] as $i => [$m, $h]): ?>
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
          <p>Transformasi event Anda dalam 4 langkah strategis. Simpel, cepat, dan efektif.</p>
        </div>
        <ol class="timeline">
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 01</span>
              <h3>Daftar &amp; Buat Akun</h3>
              <p>Mulai perjalanan Anda dengan registrasi yang mudah. Baik sebagai Event Organizer maupun Sponsor, prosesnya cepat dan intuitif agar Anda bisa segera fokus pada tujuan utama Anda.</p>
            </div>
            <span class="step-n" aria-hidden="true">01</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win"><i class="r"></i><i class="y"></i><i class="g"></i><span class="l w60"></span><span class="l w90"></span><span class="box"><span class="l w70"></span><span class="l w90"></span></span></div>
            </div>
          </li>
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 02</span>
              <h3>Posting Event</h3>
              <p>Ceritakan detail event Anda. Jelaskan visi, target audiens, dan nilai jual uniknya. Semakin jelas informasi yang Anda berikan, semakin besar peluang menarik sponsor yang tepat.</p>
            </div>
            <span class="step-n" aria-hidden="true">02</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win">
                <div class="win-head"><b>Form Publikasi Event</b><i class="g"></i></div><span class="inp">Nama Acara: Sound of Nation 2026</span>
                <div class="two"><span class="inp">Estimasi: 15.000 Pax</span><span class="inp">Kota: Bandung</span></div>
              </div>
            </div>
          </li>
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 03</span>
              <h3>Terima Proposal</h3>
              <p>Sponsor yang tertarik akan mengajukan penawaran. Review proposal yang masuk, diskusikan detailnya, dan pilih mitra yang paling sejalan dengan visi event Anda.</p>
            </div>
            <span class="step-n" aria-hidden="true">03</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win">
                <div class="win-head"><b>Peluang Masuk (3)</b><span class="mono-g">Tawaran Baru</span></div>
                <div class="offer">
                  <div><b>Fintech Co. Indonesia</b><small>Paket Gold • IDR 50.000.000</small></div><span class="mini-btn">Tinjau</span>
                </div>
              </div>
            </div>
          </li>
          <li class="step">
            <div class="step-text"><span class="step-k">Langkah 04</span>
              <h3>Event Sukses!</h3>
              <p>Saatnya eksekusi! Jalankan event Anda dengan dukungan penuh dari sponsor. Raih kesuksesan bersama dan bangun relasi jangka panjang untuk event-event selanjutnya.</p>
            </div>
            <span class="step-n" aria-hidden="true">04</span>
            <div class="step-illus" aria-hidden="true">
              <div class="win center"><span class="ok"><?= ms('check_circle') ?></span><b>Proposal Disetujui &amp; Kemitraan Aktif</b><small>Discussion Room terbuka dan EO dapat menyetujui tampilan Partner Kami.</small></div>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <section class="section partner" id="partner" aria-labelledby="judulPartner">
      <div class="wrap">
        <div class="sec-head">
          <h2 id="judulPartner">Partner <span class="grad">SponSort</span></h2>
          <p>Tumbuh dan berkembang bersama ratusan perusahaan BUMN, multinasional, serta startup terdepan di Indonesia dalam satu wadah yang terintegrasi.</p>
        </div>
        <div class="orbit" role="img" aria-label="Partner SponSort: BUMN Indonesia, Danantara Indonesia, Telkomsel, BCA, Intel, Google, Microsoft, Meta, goto Financial, dan mandiri, mengelilingi SponSort Hub">
          <span class="ring r1"></span><span class="ring r2"></span><span class="ring r3"></span><span class="ring r4"></span>
          <?php
          $partners = [
            ['BUMN', 'Indonesia', 'p-bumn'],
            ['Danantara', 'Indonesia', 'p-dana'],
            ['Telkomsel', 'Ecosystem', 'p-tsel'],
            ['BCA', 'Priority', 'p-bca'],
            ['intel.', '', 'p-intel'],
            ['Google', 'Partner', 'p-google'],
            ['Microsoft', 'Partner', 'p-ms'],
            ['Meta', '', 'p-meta'],
            ['goto', 'Financial', 'p-goto'],
            ['mandiri', 'Livin\'', 'p-mandiri'],
          ];
          foreach ($partners as [$n, $s, $cls]): ?>
            <span class="orb <?= $cls ?>"><b><?= e($n) ?></b><?php if ($s): ?><small><?= e($s) ?></small><?php endif; ?></span>
          <?php endforeach; ?>
          <span class="hub"><span class="hub-mark"><?= ms('all_inclusive') ?></span><span class="hub-label">Spon<span class="blue-text">Sort</span> Hub</span></span>
        </div>
      </div>
    </section>

    <section class="section" id="testimoni" aria-labelledby="judulKlien">
      <div class="wrap testi-grid">
        <div class="testi-intro">
          <h2 id="judulKlien">Apa Kata Klien &amp; Mitra Kami</h2>
          <p>Kami telah menghubungkan ribuan event organizer inovatif dengan ratusan brand bonafide untuk menghasilkan dampak sponsorship miliaran rupiah tanpa hambatan birokrasi konvensional.</p>
          <div class="testi-stats">
            <div><b>52+</b><span>Testimonials</span></div>
            <div><b>1.2M+</b><span>Audiens Terpapar</span></div>
          </div>
        </div>
        <div class="testi-cards">
          <?php
          $testis = [
            ['Aris Prasetyo', '@aris_festlead', 'Sangat mempermudah pitching proposal sponsorship. Dalam 1 minggu sudah deal 3 sponsor utama untuk festival musik kami!', '#event_sponsorship #musicfest', 'img'],
            ['Sarah Vania', '@sarah_corpbrand', 'This is a top quality platform. Kami sebagai brand bisa menyaring ratusan proposal dengan parameter ROI yang jelas dan terukur.', '#roi #brandmarketing', 'navy2'],
            ['Dhimas Anggara', '@dhimas_eopro', 'Alur status proposal dan Discussion Room terenkripsi membuat koordinasi EO dan sponsor jauh lebih rapi dan transparan.', '#proposal #sponsort', 'mid'],
            ['Nadia Utami', '@nadia_kampusevent', 'Finally, I\'ve found a service that covers all bases for both grassroots and professional events. Fitur kalkulasi demografi audiens sangat membantu!', '#community #innovation', 'pale'],
            ['Budi Santoso', '@budi_techsummit', 'Simply the best. Better than all conventional agency pitching. Rekomendasi wajib untuk penggiat seminar tech dan industri kreatif.', '#techsummit #networking', 'sky'],
            ['Kevin Alamsyah', '@kevin_growth', 'Kolaborasi antar brand dan event tidak lagi terhalang birokrasi berbelit. Dashboard SponSort memberi transparansi menyeluruh dari hari pertama.', '#growth #sponsorship', 'navy'],
          ];
          foreach ($testis as [$name, $handle, $quote, $tags, $av]): ?>
            <figure class="tcard">
              <figcaption class="who">
                <?php if ($av === 'img'): ?>
                  <img src="assets/asset-image/home/home-avatar.webp" alt="" width="36" height="36" class="tav">
                <?php else: ?>
                  <span class="tav tav-<?= $av ?>" aria-hidden="true"><?= e(initials($name)) ?></span>
                <?php endif; ?>
                <div><b><?= e($name) ?></b><span><?= e($handle) ?></span></div>
              </figcaption>
              <blockquote><?= e($quote) ?></blockquote>
              <p class="tags"><?= e($tags) ?></p>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section final-sec" aria-labelledby="judulGabung">
      <div class="wrap">
        <div class="final">
          <dl class="final-stats">
            <div>
              <dt>Event Organizers</dt>
              <dd>1,371</dd>
            </div>
            <div>
              <dt>Brand Partners</dt>
              <dd>686</dd>
            </div>
            <div>
              <dt>Events Successfully Funded</dt>
              <dd>3,427</dd>
            </div>
            <div>
              <dt>Cities Covered</dt>
              <dd>72</dd>
            </div>
          </dl>
          <h2 id="judulGabung">Bergabung dengan komunitas sponsor terbesar di Indonesia</h2>
          <p>Wujudkan sinergi spektakuler antara ide kreatif Anda dan dukungan sponsor bonafide.</p>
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
          <p>Platform digital pencarian dan pengajuan sponsorship untuk menghubungkan Event Organizer dan Company secara terstruktur, transparan, dan selaras dengan SDG 8 &amp; SDG 17.</p>
        </div>
        <nav aria-labelledby="fPerusahaan">
          <h3 id="fPerusahaan">Perusahaan</h3>
          <ul>
            <li><a href="#tentang">Tentang Kami</a></li>
            <li><a href="register.php">Karir</a></li>
            <li><a href="#testimoni">Blog</a></li>
            <li><a href="#partner">Partner</a></li>
          </ul>
        </nav>
        <nav aria-labelledby="fDukungan">
          <h3 id="fDukungan">Dukungan</h3>
          <ul>
            <li><a href="#cara-kerja">Bantuan</a></li>
            <li><a href="#kenapa">FAQ</a></li>
            <li><a href="login.php">Kontak</a></li>
            <li><a href="sdg.php">Status Sistem</a></li>
          </ul>
        </nav>
        <nav aria-labelledby="fLegal">
          <h3 id="fLegal">Legal</h3>
          <ul>
            <li><a href="#tentang">Syarat &amp; Ketentuan</a></li>
            <li><a href="#tentang">Kebijakan Privasi</a></li>
            <li><a href="sdg.php">Dampak SDG</a></li>
            <li><a href="#tentang">Lisensi</a></li>
          </ul>
        </nav>
      </div>
      <div class="foot-bottom"><span>&copy; 2026 SponSort</span><span>Next-generation sponsorship infrastructure for Indonesia.</span></div>
    </div>
  </footer>

  <script>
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
      if (stack) setTimeout(() => stack.remove(), 5500);
    })();
  </script>
</body>

</html>