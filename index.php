<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = current_user();
$flash = function_exists('get_flash') ? get_flash() : null;
$ctaHref = $user ? role_workspace_url($user['role']) : 'register.php';
$eoHref = $user ? role_workspace_url($user['role']) : 'register.php?role=EO';
$companyHref = $user ? role_workspace_url($user['role']) : 'register.php?role=COMPANY';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#081F5C">
<title>SponSort — Platform Sponsorship Terpadu Indonesia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Lato:wght@400;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>

<?php if ($flash): ?>
  <div class="toast-stack" id="flashToastStack">
    <div class="toast toast-<?= e($flash['type']) ?>" role="alert">
      <span><?= e($flash['message']) ?></span>
      <button type="button" class="toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
  </div>
<?php endif; ?>

<!-- ===================== NAV ===================== -->
<header class="nav">
  <div class="container nav-inner">
    <a class="logo" href="index.php">
      <span class="logo-mark" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>
      </span>
      SponSort
    </a>
    <nav aria-label="Navigasi utama">
      <ul class="nav-links">
        <li><a href="#fitur">Fitur</a></li>
        <li><a href="#cara-kerja">Cara Kerja</a></li>
        <li><a href="#partner">Partner</a></li>
        <li><a href="#testimoni">Testimoni</a></li>
      </ul>
    </nav>
    <div class="nav-cta">
      <?php if ($user): ?>
        <a class="btn btn-primary" href="<?= e(role_workspace_url($user['role'])) ?>">Workspace (<?= e($user['role']) ?>)</a>
      <?php else: ?>
        <a class="btn btn-secondary" href="login.php">Masuk</a>
        <a class="btn btn-primary" href="register.php">Mulai Sekarang</a>
      <?php endif; ?>
      <button class="nav-burger" aria-label="Buka menu" aria-expanded="false" onclick="document.getElementById('mnav').classList.toggle('open');this.setAttribute('aria-expanded',document.getElementById('mnav').classList.contains('open'))">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#081F5C" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
    </div>
  </div>
  <nav class="nav-mobile" id="mnav" aria-label="Navigasi mobile">
    <a href="#fitur">Fitur</a>
    <a href="#cara-kerja">Cara Kerja</a>
    <a href="#partner">Partner</a>
    <a href="#testimoni">Testimoni</a>
    <?php if ($user): ?>
      <a href="<?= e(role_workspace_url($user['role'])) ?>">Workspace (<?= e($user['role']) ?>)</a>
    <?php else: ?>
      <a href="login.php">Masuk</a>
      <a href="register.php">Mulai Sekarang</a>
    <?php endif; ?>
  </nav>
</header>

<!-- ===================== HERO ===================== -->
<section class="hero">
  <div class="container hero-inner">
    <div>
      <span class="overline" data-anim style="--d:0ms">Platform Sponsorship Terpadu</span>
      <h1 style="margin-top:14px;--d:100ms" data-anim>Cari dana event atau cari kemitraan? <em>Wujudkan di sini.</em></h1>
      <p class="sub" data-anim style="--d:200ms">Satu pintu bagi Penyelenggara Acara untuk mendapatkan sponsor tanpa ribet — dan akses eksklusif bagi brand untuk hadir di ribuan event berkualitas di Indonesia.</p>
      <div class="hero-cta" id="mulai">
        <a class="btn btn-primary btn-lg" href="<?= e($eoHref) ?>">Daftar Event Organizer</a>
        <a class="btn btn-secondary btn-lg" href="<?= e($companyHref) ?>">Daftar Mitra Sponsor</a>
      </div>
      <div class="hero-proof">
        <span class="proof-chip"><span class="dot"></span>1.000+ EO terdaftar</span>
        <span class="proof-chip"><span class="dot"></span>500+ sponsor aktif</span>
        <span class="proof-chip"><span class="dot"></span>Escrow otomatis &amp; LPJ transparan</span>
      </div>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <div class="pcard pcard-a">
        <div class="row" style="margin-top:0"><h4>Jakarta Tech Summit</h4><span class="pill pill-success">MATCHED</span></div>
        <div class="meta">Diselenggarakan oleh Nexa Labs · Jakarta</div>
        <div class="row"><span>Target dana</span><span class="num">IDR 350.000.000</span></div>
        <div class="pbar"><i style="width:85%"></i></div>
        <div class="row"><span class="meta">Terkumpul 85%</span><span class="num" style="color:var(--success)">IDR 297,5M</span></div>
      </div>
      <div class="pcard pcard-b">
        <div class="row" style="margin-top:0"><h4>Automated Escrow</h4><span class="pill pill-info">TERKUNCI</span></div>
        <div class="meta">Mitra brand · Telkomsel Enterprise — Platinum Tier</div>
        <div class="row"><span>Nilai kontrak</span><span class="num">IDR 75.000.000</span></div>
        <div class="row"><span class="meta">Tahap 2 dari 3 milestone tercapai</span></div>
      </div>
      <div class="pcard pcard-c">
        <div class="row" style="margin-top:0"><h4>Brand Engagement</h4><span class="pill pill-success">CONFIRMED</span></div>
        <div class="row"><span>Total audiens terpapar</span><span class="num" style="color:var(--planetary)">+184,2K</span></div>
        <div class="row"><span class="meta">15 brand terkoneksi minggu ini</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== VALUE PROPS ===================== -->
<section class="values" id="fitur">
  <div class="container">
    <div class="sec-head sec-center reveal">
      <span class="overline" data-anim style="--d:0ms">Kenapa SponSort</span>
      <h2 data-anim style="--d:100ms">Infrastruktur sponsorship yang <em>lengkap dari hulu ke hilir</em></h2>
      <p data-anim style="--d:200ms">Dari pencocokan hingga laporan pertanggungjawaban — semua dalam satu platform.</p>
    </div>
    <div class="value-grid">
      <article class="value reveal">
        <div class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l2.4 5.3 5.6.6-4.2 3.9 1.2 5.6L12 14.6 7 17.4l1.2-5.6L4 7.9l5.6-.6z"/></svg></div>
        <h3>AI Matching Akurat</h3>
        <p>Algoritma menganalisis demografi audiens dan objektif ROI, lalu memasangkan event dengan sponsor yang tepat — cepat dan terukur.</p>
      </article>
      <article class="value reveal">
        <div class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="10" width="18" height="11" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/></svg></div>
        <h3>Automated Escrow</h3>
        <p>Dana ditampung dalam escrow protektif dan dicairkan bertahap sesuai milestone kerja — EO dan sponsor sama-sama tenang sampai LPJ selesai.</p>
      </article>
      <article class="value reveal">
        <div class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 15l2 2 4-4"/></svg></div>
        <h3>Kontrak Digital</h3>
        <p>Proposal digital terverifikasi, smart contract, serta MoU/NDA otomatis — tanpa birokrasi konvensional yang berbelit.</p>
      </article>
      <article class="value reveal">
        <div class="ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg></div>
        <h3>Dashboard Analitik</h3>
        <p>Pelaporan analitik dan impresi real-time, plus jaringan EO dan brand terverifikasi di 38 provinsi Indonesia.</p>
      </article>
    </div>
  </div>
</section>

<!-- ===================== SPLIT EO / BRAND ===================== -->
<section class="split">
  <div class="container">
    <div class="sec-head reveal">
      <span class="overline" style="color:var(--universe);--d:0ms" data-anim>Mulai Bermitra</span>
      <h2 data-anim style="--d:100ms">Dua sisi, <em style="color:var(--venus)">satu platform</em></h2>
      <p data-anim style="--d:200ms">Temukan peluang kolaborasi, bangun kemitraan, dan wujudkan event yang lebih berdampak.</p>
    </div>
    <div class="split-grid">
      <article class="split-card reveal">
        <span class="pill pill-info tag">UNTUK EVENT ORGANIZER</span>
        <svg class="illus" viewBox="0 0 480 160" role="img" aria-label="Ilustrasi event organizer: panggung dan audiens" style="height:auto">
          <rect x="0" y="0" width="480" height="160" rx="12" fill="#0D2A78"/>
          <rect x="170" y="44" width="140" height="72" rx="8" fill="#334EAC"/>
          <rect x="186" y="60" width="108" height="8" rx="4" fill="#BAD6EB"/>
          <rect x="200" y="76" width="80" height="6" rx="3" fill="#7096D1"/>
          <rect x="228" y="116" width="24" height="16" rx="2" fill="#7096D1"/>
          <g fill="#BAD6EB"><circle cx="60" cy="120" r="12"/><circle cx="100" cy="126" r="10"/><circle cx="140" cy="122" r="11"/><circle cx="340" cy="122" r="11"/><circle cx="380" cy="126" r="10"/><circle cx="420" cy="120" r="12"/></g>
          <g fill="#334EAC"><circle cx="60" cy="98" r="7"/><circle cx="100" cy="104" r="6"/><circle cx="140" cy="100" r="6.5"/><circle cx="340" cy="100" r="6.5"/><circle cx="380" cy="104" r="6"/><circle cx="420" cy="98" r="7"/></g>
        </svg>
        <h3>Temukan sponsor untuk event Anda</h3>
        <ul>
          <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>Daftar gratis — tanpa biaya memposting profil atau draft proposal</li>
          <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>Matching terverifikasi dengan kalkulasi ROI transparan</li>
          <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>Komunikasi langsung dengan sponsor di satu tempat</li>
        </ul>
        <a class="btn btn-primary" href="<?= e($eoHref) ?>">Daftar Event Organizer</a>
      </article>
      <article class="split-card reveal">
        <span class="pill pill-info tag">UNTUK BRAND &amp; PERUSAHAAN</span>
        <svg class="illus" viewBox="0 0 480 160" role="img" aria-label="Ilustrasi brand: dashboard ROI dan target audiens" style="height:auto">
          <rect x="0" y="0" width="480" height="160" rx="12" fill="#0D2A78"/>
          <rect x="36" y="32" width="220" height="96" rx="8" fill="#334EAC"/>
          <polyline points="52,108 92,84 128,92 168,60 208,68 240,44" fill="none" stroke="#BAD6EB" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="168" cy="60" r="5" fill="#FFF9F0"/>
          <g transform="translate(300,36)"><circle cx="60" cy="44" r="40" fill="none" stroke="#7096D1" stroke-width="10"/><circle cx="60" cy="44" r="40" fill="none" stroke="#BAD6EB" stroke-width="10" stroke-dasharray="190 251" stroke-linecap="round" transform="rotate(-90 60 44)"/><text x="60" y="50" text-anchor="middle" font-family="Outfit,sans-serif" font-size="20" font-weight="600" fill="#FFF9F0">76%</text></g>
        </svg>
        <h3>Temukan event yang tepat untuk brand Anda</h3>
        <ul>
          <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>Kurasi proposal berkualitas sesuai target audiens yang relevan</li>
          <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>Saring ratusan proposal dengan parameter ROI yang jelas</li>
          <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>Transparansi penuh dari penawaran hingga laporan impresi</li>
        </ul>
        <a class="btn btn-secondary" href="<?= e($companyHref) ?>" style="background:#fff">Daftar Mitra Sponsor</a>
      </article>
    </div>
  </div>
</section>

<!-- ===================== CARA KERJA ===================== -->
<section class="steps" id="cara-kerja">
  <div class="container">
    <div class="sec-head reveal">
      <span class="overline" data-anim style="--d:0ms">Cara Kerja</span>
      <h2 data-anim style="--d:100ms">Dari ide ke event sukses dalam <em>empat langkah</em></h2>
      <p data-anim style="--d:200ms">Simpel, cepat, dan efektif — Anda fokus pada acara, kami urus kemitraannya.</p>
    </div>
    <div class="step-list">
      <div class="step reveal">
        <span class="n">01</span>
        <div><h3>Daftar &amp; buat akun</h3><p>Registrasi mudah, baik sebagai Event Organizer maupun Sponsor. Prosesnya cepat dan intuitif agar Anda bisa segera fokus pada tujuan utama.</p>
          <svg class="step-illus" viewBox="0 0 180 96" role="img" aria-label="Ilustrasi formulir pendaftaran"><rect width="180" height="96" rx="10" fill="#FFFFFF" stroke="#E7E0D2"/><rect x="16" y="16" width="70" height="8" rx="4" fill="#BAD6EB"/><rect x="16" y="34" width="148" height="12" rx="6" fill="#F7F2EB" stroke="#E7E0D2"/><rect x="16" y="54" width="148" height="12" rx="6" fill="#F7F2EB" stroke="#E7E0D2"/><rect x="16" y="74" width="56" height="12" rx="6" fill="#334EAC"/></svg>
        </div>
      </div>
      <div class="step reveal">
        <span class="n">02</span>
        <div><h3>Posting event Anda</h3><p>Ceritakan visi, target audiens, dan nilai jual uniknya. Semakin jelas informasinya, semakin besar peluang menarik sponsor yang tepat.</p>
          <svg class="step-illus" viewBox="0 0 180 96" role="img" aria-label="Ilustrasi kartu event yang dipublikasikan"><rect width="180" height="96" rx="10" fill="#FFFFFF" stroke="#E7E0D2"/><rect x="12" y="12" width="88" height="56" rx="6" fill="#D0E3FF"/><path d="M12 52l22-16 16 12 18-14 32 22v12H12z" fill="#7096D1"/><circle cx="32" cy="26" r="6" fill="#FFF9F0"/><rect x="110" y="16" width="58" height="8" rx="4" fill="#BAD6EB"/><rect x="110" y="32" width="44" height="6" rx="3" fill="#F7F2EB" stroke="#E7E0D2"/><rect x="110" y="46" width="50" height="6" rx="3" fill="#F7F2EB" stroke="#E7E0D2"/><rect x="12" y="76" width="60" height="10" rx="5" fill="#334EAC"/></svg>
        </div>
      </div>
      <div class="step reveal">
        <span class="n">03</span>
        <div><h3>Terima &amp; tinjau proposal</h3><p>Sponsor yang tertarik mengajukan penawaran. Diskusikan detailnya di dalam platform dan pilih mitra yang paling sejalan dengan visi event Anda.</p>
          <svg class="step-illus" viewBox="0 0 180 96" role="img" aria-label="Ilustrasi daftar proposal masuk"><rect width="180" height="96" rx="10" fill="#FFFFFF" stroke="#E7E0D2"/><rect x="12" y="14" width="156" height="20" rx="6" fill="#F7F2EB"/><circle cx="26" cy="24" r="6" fill="#334EAC"/><rect x="40" y="20" width="70" height="8" rx="4" fill="#BAD6EB"/><rect x="140" y="20" width="20" height="8" rx="4" fill="#D0E3FF"/><rect x="12" y="42" width="156" height="20" rx="6" fill="#F7F2EB"/><circle cx="26" cy="52" r="6" fill="#7096D1"/><rect x="40" y="48" width="88" height="8" rx="4" fill="#BAD6EB"/><rect x="12" y="70" width="156" height="16" rx="6" fill="#E4F1EB"/><path d="M22 78l4 4 8-8" stroke="#2E7D5B" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/><rect x="40" y="74" width="60" height="8" rx="4" fill="#BAD6EB"/></svg>
        </div>
      </div>
      <div class="step reveal">
        <span class="n">04</span>
        <div><h3>Event sukses, dana cair</h3><p>Jalankan event dengan dukungan penuh sponsor. Dana escrow dicairkan sesuai milestone, LPJ terverifikasi, dan relasi jangka panjang terbangun.</p>
          <svg class="step-illus" viewBox="0 0 180 96" role="img" aria-label="Ilustrasi milestone escrow selesai"><rect width="180" height="96" rx="10" fill="#FFFFFF" stroke="#E7E0D2"/><g stroke="#D3C9B7" stroke-width="2"><line x1="34" y1="48" x2="146" y2="48"/></g><circle cx="34" cy="48" r="9" fill="#2E7D5B"/><path d="M30 48l3 3 6-6" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/><circle cx="90" cy="48" r="9" fill="#2E7D5B"/><path d="M86 48l3 3 6-6" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/><circle cx="146" cy="48" r="9" fill="#334EAC"/><path d="M142 48l3 3 6-6" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/><rect x="52" y="72" width="76" height="12" rx="6" fill="#E4F1EB"/><text x="90" y="81" text-anchor="middle" font-family="Lato,sans-serif" font-size="8" font-weight="700" fill="#2E7D5B">LPJ TERVERIFIKASI</text></svg>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== PARTNER + TESTIMONI ===================== -->
<section class="proof" id="partner">
  <div class="container">
    <div class="sec-head reveal" id="testimoni">
      <span class="overline" data-anim style="--d:0ms">Ekosistem</span>
      <h2 data-anim style="--d:100ms">Tumbuh bersama <em>partner terpercaya</em></h2>
      <p data-anim style="--d:200ms">Berkembang bersama perusahaan BUMN, multinasional, dan startup terdepan di Indonesia dalam satu wadah terintegrasi.</p>
    </div>
    <p class="orbit-note reveal">Sebagian logo partner ditampilkan atas persetujuan masing-masing pihak.</p>
    <div class="marquee reveal" role="region" aria-label="Partner SponSort">
      <div class="marquee-track">
        <span class="partner-chip">Telkomsel</span>
        <span class="partner-chip">BCA</span>
        <span class="partner-chip">Mandiri</span>
        <span class="partner-chip">Danantara</span>
        <span class="partner-chip">Google</span>
        <span class="partner-chip">Microsoft</span>
        <span class="partner-chip">Meta</span>
        <span class="partner-chip">Intel</span>
        <span class="partner-chip">Goto</span>
        <span class="partner-chip" aria-hidden="true">Telkomsel</span>
        <span class="partner-chip" aria-hidden="true">BCA</span>
        <span class="partner-chip" aria-hidden="true">Mandiri</span>
        <span class="partner-chip" aria-hidden="true">Danantara</span>
        <span class="partner-chip" aria-hidden="true">Google</span>
        <span class="partner-chip" aria-hidden="true">Microsoft</span>
        <span class="partner-chip" aria-hidden="true">Meta</span>
        <span class="partner-chip" aria-hidden="true">Intel</span>
        <span class="partner-chip" aria-hidden="true">Goto</span>
      </div>
    </div>
    <div class="tgrid">
      <article class="tcard reveal">
        <p>“Sangat mempermudah pitching proposal sponsorship. Dalam satu minggu sudah deal dengan tiga sponsor utama untuk festival musik kami!”</p>
        <div class="who"><span class="avatar">AP</span><div><b>Aris Prasetyo</b><span>Event Organizer · Festival Musik</span></div></div>
      </article>
      <article class="tcard reveal">
        <p>“Platform berkualitas. Sebagai brand, kami bisa menyaring ratusan proposal dengan parameter ROI yang jelas dan terukur.”</p>
        <div class="who"><span class="avatar">SV</span><div><b>Sarah Vania</b><span>Corporate Brand Manager</span></div></div>
      </article>
      <article class="tcard reveal">
        <p>“Proses pencairan dana via automated escrow sangat aman dan profesional. EO maupun sponsor sama-sama tenang sampai LPJ selesai.”</p>
        <div class="who"><span class="avatar">DA</span><div><b>Dhimas Anggara</b><span>EO Professional</span></div></div>
      </article>
      <article class="tcard reveal">
        <p>“Akhirnya ada layanan yang mencakup event akar rumput maupun profesional. Fitur kalkulasi demografi audiens sangat membantu.”</p>
        <div class="who"><span class="avatar">NU</span><div><b>Nadia Utami</b><span>Kampus Event Lead</span></div></div>
      </article>
      <article class="tcard reveal">
        <p>“Lebih baik daripada pitching lewat agensi konvensional. Rekomendasi wajib untuk penggiat seminar tech dan industri kreatif.”</p>
        <div class="who"><span class="avatar">BS</span><div><b>Budi Santoso</b><span>Tech Summit Organizer</span></div></div>
      </article>
      <article class="tcard reveal">
        <p>“Kolaborasi brand dan event tidak lagi terhalang birokrasi. Dashboard SponSort memberi transparansi menyeluruh sejak hari pertama.”</p>
        <div class="who"><span class="avatar">KA</span><div><b>Kevin Alamsyah</b><span>Growth Partnerships</span></div></div>
      </article>
    </div>
  </div>
</section>

<!-- ===================== STATS ===================== -->
<section class="stats">
  <div class="container">
    <div class="stats-grid">
      <div class="stat reveal"><div class="big">1.371</div><div class="lbl">Event Organizer</div></div>
      <div class="stat reveal"><div class="big">686</div><div class="lbl">Brand Partner</div></div>
      <div class="stat reveal"><div class="big">3.427</div><div class="lbl">Event Terdanai</div></div>
      <div class="stat reveal"><div class="big">72</div><div class="lbl">Kota Terjangkau</div></div>
    </div>
  </div>
</section>

<!-- ===================== FINAL CTA ===================== -->
<section class="final">
  <div class="container">
    <div class="final-card reveal">
      <h2>Bergabung dengan komunitas sponsorship terbesar di Indonesia</h2>
      <p>Wujudkan sinergi antara ide kreatif Anda dan dukungan sponsor tepercaya — mulai hari ini, gratis.</p>
      <a class="btn btn-primary btn-lg" href="<?= e($ctaHref) ?>" style="background:#fff;color:var(--galaxy)"><?= $user ? 'Masuk ke Workspace' : 'Mulai Sekarang' ?></a>
    </div>
  </div>
</section>

<!-- ===================== FOOTER ===================== -->
<footer>
  <div class="container">
    <div class="foot-grid">
      <div class="foot-brand">
        <span class="logo" style="color:#fff">
          <span class="logo-mark" style="background:var(--planetary)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>
          </span>
          SponSort
        </span>
        <p>Platform sponsorship terpadu yang menghubungkan penyelenggara event dan mitra brand strategis secara cepat dan aman.</p>
      </div>
      <div>
        <h5>Perusahaan</h5>
        <ul><li><a href="#fitur">Tentang Kami</a></li><li><a href="sdg.php">Dampak SDG</a></li><li><a href="register.php">Karir</a></li><li><a href="#testimoni">Blog</a></li></ul>
      </div>
      <div>
        <h5>Dukungan</h5>
        <ul><li><a href="#cara-kerja">Bantuan</a></li><li><a href="#cara-kerja">FAQ</a></li><li><a href="login.php">Kontak</a></li><li><a href="sdg.php">Status Sistem</a></li></ul>
      </div>
      <div>
        <h5>Legal</h5>
        <ul><li><a href="#fitur">Syarat &amp; Ketentuan</a></li><li><a href="#fitur">Kebijakan Privasi</a></li><li><a href="#fitur">Protokol Escrow</a></li></ul>
      </div>
    </div>
    <div class="foot-bottom">
      <span>© 2026 SponSort</span>
      <span>Next-generation sponsorship infrastructure for Indonesia.</span>
    </div>
  </div>
</footer>

<script>
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.12});
document.querySelectorAll('.reveal,[data-anim]').forEach(el=>io.observe(el));

document.querySelectorAll('#mnav a').forEach(link=>{
  link.addEventListener('click',()=>{
    const mnav=document.getElementById('mnav');
    const burger=document.querySelector('.nav-burger');
    if(mnav)mnav.classList.remove('open');
    if(burger)burger.setAttribute('aria-expanded','false');
  });
});
</script>
</body>
</html>
