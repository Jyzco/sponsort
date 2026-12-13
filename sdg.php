<?php
/**
 * Halaman Dampak SDG (SDG 8 & SDG 17) yang merangkum agregasi event terpublikasi
 * serta metrik kolaborasi dari database aktual secara langsung.
 */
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

$pageTitle = 'Dampak SDG · SponSort';
require __DIR__ . '/includes/header.php';
?>

<header class="public-top">
  <?= brand_logo('index.php') ?>
  <nav aria-label="Navigasi">
    <a href="index.php" class="btn btn-ghost btn-sm hide-sm">Beranda</a>
    <?php if ($user): ?>
      <a href="<?= e(role_workspace_url($user['role'])) ?>" class="btn btn-primary btn-sm">Workspace</a>
    <?php else: ?>
      <a href="login.php" class="btn btn-primary btn-sm">Masuk</a>
    <?php endif; ?>
  </nav>
</header>

<main class="workspace-content sdg-page" id="konten">
  <div class="page-head">
    <div>
      <span class="eyebrow">Dampak SDG</span>
      <h1>Kontribusi SponSort terhadap Sustainable Development Goals</h1>
      <p>SponSort menyelaraskan proses mencari sponsor antara EO dan Company dengan tujuan pembangunan berkelanjutan, khususnya <b>SDG 8 (Decent Work and Economic Growth)</b> dan <b>SDG 17 (Partnerships for the Goals)</b>. Setiap Event juga diberi label SDG.</p>
    </div>
  </div>

  <section class="card" aria-labelledby="judulAngka">
    <h2 id="judulAngka" class="sr-only">Angka dampak</h2>
    <div class="status-numbers sdg-numbers">
      <div class="status-num is-accepted">
        <span class="status-num-label">Proposal diterima</span>
        <b><?= (int)($partnerMetrics['accepted_proposals'] ?? 0) ?></b>
        <small>Peluang kolaborasi aktif</small>
      </div>
      <div class="status-num is-new">
        <span class="status-num-label">Total Nilai Proposal Disetujui</span>
        <b class="num-sm"><?= format_rupiah($partnerMetrics['accepted_funding'] ?? 0) ?></b>
        <small>Nominal pengajuan pada proposal yang disetujui</small>
      </div>
      <div class="status-num is-review">
        <span class="status-num-label">Diskusi aktif</span>
        <b><?= (int)($partnerMetrics['active_rooms'] ?? 0) ?></b>
        <small>Percakapan EO dan Company</small>
      </div>
      <div class="status-num is-rejected">
        <span class="status-num-label">Partner Kami</span>
        <b><?= (int)($partnerMetrics['partner_logos'] ?? 0) ?></b>
        <small>Tampil dengan izin EO</small>
      </div>
    </div>
  </section>

  <div class="row-540 row-even">
    <section class="card" aria-labelledby="judulAlasan">
      <h2 id="judulAlasan">Mengapa SDG ini</h2>
      <div class="stack mt-16" style="gap:20px">
        <div class="sdg-explain">
          <span class="sdg-badge sdg-8">SDG 8</span>
          <div>
            <h3>Decent Work and Economic Growth (Target 8.3 dan 8.6)</h3>
            <p class="muted mb-0">Kuesioner SponSort (36 responden) menunjukkan 38,9% penyelenggara Event bergantung pada koneksi pribadi untuk mendapat dana. SponSort membuka akses yang setara bagi panitia mahasiswa, komunitas lokal, dan UMKM untuk menawarkan Event secara profesional kepada brand.</p>
          </div>
        </div>
        <div class="sdg-explain">
          <span class="sdg-badge sdg-17">SDG 17</span>
          <div>
            <h3>Partnerships for the Goals (Target 17.17)</h3>
            <p class="muted mb-0">Kemitraan EO, Company, dan komunitas dibangun secara terbuka: preferensi saat mendaftar (minimal 3 minat dan 2 tujuan), status proposal yang jelas, dan Diskusi terenkripsi.</p>
          </div>
        </div>
        <div class="sdg-explain">
          <span class="sdg-badge sdg-12">4 &amp; 12</span>
          <div>
            <h3>Quality Education dan Responsible Consumption</h3>
            <p class="muted mb-0">Setiap Event ditandai fokus SDG-nya, misalnya Workshop Ekonomi Sirkular untuk SDG 12 atau Hackathon Edukasi untuk SDG 4, sehingga tim CSR bisa menyalurkan dukungan dengan tepat.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="card" aria-labelledby="judulSebaran">
      <h2 id="judulSebaran">Event aktif per SDG</h2>
      <p class="muted">Event yang sudah dipublikasikan, dikelompokkan menurut fokus SDG.</p>
      <?php if (empty($sdgBreakdown)): ?>
        <div class="empty-state">
          <span class="empty-icon"><?= icon('leaf', 74) ?></span>
          <h3>Belum ada Event</h3>
          <p>Event yang dipublikasikan akan muncul di sini.</p>
        </div>
      <?php else: ?>
        <div class="stack mt-16" style="gap:20px">
          <?php
          $maxCnt = max(1, ...array_map(fn($r) => (int)$r['event_count'], $sdgBreakdown));
          foreach ($sdgBreakdown as $row):
            $pct = (int)round(((int)$row['event_count'] / $maxCnt) * 100);
          ?>
            <div class="sdg-bar-item">
              <div class="space-between gap-12"><b><?= e($row['sdg_goal']) ?></b><span class="muted num"><?= (int)$row['event_count'] ?> Event</span></div>
              <div class="progress-track" role="img" aria-label="<?= (int)$row['event_count'] ?> Event"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
              <span class="muted" style="font-size:14px"><?= number_format((int)$row['total_attendees'], 0, ',', '.') ?> peserta · target dana <?= format_rupiah($row['total_funding']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
