<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = current_user();

$sdgBreakdown = db_fetch_all(
    'SELECT sdg_goal,
            COUNT(*) AS event_count,
            COALESCE(SUM(funding_target), 0) AS total_funding,
            COALESCE(SUM(estimated_attendees), 0) AS total_attendees
     FROM event
     WHERE event_status = "PUBLISHED"
     GROUP BY sdg_goal
     ORDER BY event_count DESC'
);

$partnerMetrics = db_fetch_one(
    'SELECT
       (SELECT COUNT(*) FROM proposal WHERE status = "ACCEPTED") AS accepted_proposals,
       (SELECT COUNT(*) FROM partner_display_approval WHERE status = "APPROVED") AS partner_logos,
       (SELECT COUNT(*) FROM conversation WHERE state = "OPEN") AS active_rooms,
       (SELECT COALESCE(SUM(requested_amount), 0) FROM proposal WHERE status = "ACCEPTED") AS accepted_funding'
);

$pageTitle = 'SponSort · SDG Alignment & Impact Dashboard';
$bodyClass = 'landing-body';
require __DIR__ . '/includes/header.php';
?>

<header class="landing-nav">
  <div class="container nav-inner">
    <a href="index.php" class="brand brand-light">
      <span class="brand-mark" style="background:#334EAC">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>
      </span>
      <span>SponSort<span class="brand-dot">.</span></span>
    </a>
    <nav class="nav-links">
      <a href="index.php">Beranda</a>
      <a href="sdg.php" class="active">SDG Alignment</a>
      <?php if ($user): ?>
        <a href="<?= e(role_workspace_url($user['role'])) ?>">Kembali ke Workspace</a>
      <?php endif; ?>
    </nav>
    <div class="nav-cta">
      <?php if ($user): ?>
        <a href="<?= e(role_workspace_url($user['role'])) ?>" class="btn btn-primary btn-sm">Workspace <?= e($user['role']) ?></a>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary btn-sm">Masuk / Demo</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<section class="hero-cosmic" style="padding:48px 0">
  <div class="container">
    <span class="eyebrow-pill">FINAL PROJECT SDG ALIGNMENT</span>
    <h1 class="mt-14">Kontribusi SponSort terhadap Sustainable Development Goals</h1>
    <p class="hero-lead" style="max-width:780px">
      SponSort menyelaraskan proses discovery sponsorship B2B dengan tujuan pembangunan berkelanjutan — khususnya <strong>SDG 8 (Decent Work and Economic Growth)</strong> dan <strong>SDG 17 (Partnerships for the Goals)</strong>, serta pelabelan SDG pada setiap event komunitas, pendidikan, dan lingkungan.
    </p>
  </div>
</section>

<section class="section-light">
  <div class="container">
    <div class="grid-4 mb-24">
      <div class="card stat-card">
        <div class="small muted">Kemitraan Disetujui (ACCEPTED)</div>
        <div class="stat-num"><?= (int)($partnerMetrics['accepted_proposals'] ?? 0) ?></div>
        <div class="small muted">Peluang kolaborasi aktif</div>
      </div>
      <div class="card stat-card">
        <div class="small muted">Total Komitmen Proposal Disetujui</div>
        <div class="stat-num" style="font-size:22px"><?= format_rupiah($partnerMetrics['accepted_funding'] ?? 0) ?></div>
        <div class="small muted">Dukungan ekonomi kreatif &amp; komunitas</div>
      </div>
      <div class="card stat-card">
        <div class="small muted">Ruang Diskusi Aktif (E2EE)</div>
        <div class="stat-num"><?= (int)($partnerMetrics['active_rooms'] ?? 0) ?></div>
        <div class="small muted">Kolaborasi langsung EO &amp; Perusahaan</div>
      </div>
      <div class="card stat-card">
        <div class="small muted">Partner Kami Terverifikasi</div>
        <div class="stat-num"><?= (int)($partnerMetrics['partner_logos'] ?? 0) ?></div>
        <div class="small muted">Dengan persetujuan eksplisit EO</div>
      </div>
    </div>

    <div class="split-2">
      <div class="card">
        <h3>Justifikasi SDG Utama Platform</h3>
        <div class="stack mt-14">
          <div class="sdg-explain">
            <span class="sdg-badge sdg-8">SDG 8</span>
            <div>
              <strong>Decent Work and Economic Growth (Target 8.3 &amp; 8.6)</strong>
              <p class="small muted mb-0">
                Riset kuesioner SponSort (36 responden) menunjukkan 38,9% penyelenggara event bergantung pada koneksi pribadi untuk memperoleh pendanaan. SponSort membuka akses setara bagi panitia mahasiswa, komunitas lokal, dan penyelenggara UMKM agar dapat memasarkan acara mereka secara profesional kepada brand sponsor — menciptakan peluang kerja kreatif, pameran karier, dan pertumbuhan UMKM.
              </p>
            </div>
          </div>
          <div class="sdg-explain">
            <span class="sdg-badge sdg-17">SDG 17</span>
            <div>
              <strong>Partnerships for the Goals (Target 17.17)</strong>
              <p class="small muted mb-0">
                Membangun infrastruktur kemitraan multi-pihak (EO, Perusahaan, Komunitas) yang transparan melalui mekanisme onboarding preferensi (≥3 minat &amp; ≥2 objektif), pelacakan status proposal yang pasti, serta ruang komunikasi terenkripsi.
              </p>
            </div>
          </div>
          <div class="sdg-explain">
            <span class="sdg-badge sdg-12">SDG 4 &amp; 12</span>
            <div>
              <strong>Quality Education &amp; Responsible Consumption</strong>
              <p class="small muted mb-0">
                Setiap Event yang dibuat EO menandai fokus SDG yang relevan (seperti Workshop Ekonomi Sirkular untuk SDG 12 atau Hackathon Edukasi untuk SDG 4), memudahkan tim CSR/TJSL perusahaan menyalurkan dukungan secara tepat sasaran.
              </p>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <h3>Distribusi Event Aktif per SDG (Data Live MySQLi)</h3>
        <p class="small muted">Data langsung dari tabel <code>event</code> pada database <code>sponsort_db</code>:</p>
        <div class="stack mt-14">
          <?php if (empty($sdgBreakdown)): ?>
            <p class="muted small">Belum ada event terpublikasi.</p>
          <?php else: ?>
            <?php
            $maxCnt = max(1, ...array_map(fn($r) => (int)$r['event_count'], $sdgBreakdown));
            foreach ($sdgBreakdown as $row):
              $pct = (int)round(((int)$row['event_count'] / $maxCnt) * 100);
            ?>
              <div class="sdg-bar-item">
                <div class="space-between small">
                  <strong><?= e($row['sdg_goal']) ?></strong>
                  <span><?= (int)$row['event_count'] ?> Event &middot; <?= number_format((int)$row['total_attendees'], 0, ',', '.') ?> peserta</span>
                </div>
                <div class="progress-track mt-4">
                  <div class="progress-fill" style="width:<?= $pct ?>%"></div>
                </div>
                <div class="small muted mt-4">Target Pendanaan Event: <?= format_rupiah($row['total_funding']) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
