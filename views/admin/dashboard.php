<?php
/**
 * Admin Platform Overview (Privacy-First: Metadata & Analytics only, NO chat content)
 */
$kpi = db_fetch_one(
    'SELECT
       (SELECT COUNT(*) FROM user_account WHERE role = "EO") AS total_eo,
       (SELECT COUNT(*) FROM user_account WHERE role = "COMPANY") AS total_cmp,
       (SELECT COUNT(*) FROM user_account WHERE verification_status = "PENDING") AS pending_users,
       (SELECT COUNT(*) FROM event WHERE event_status = "PUBLISHED") AS published_events,
       (SELECT COUNT(*) FROM proposal) AS total_proposals,
       (SELECT COUNT(*) FROM proposal WHERE status = "ACCEPTED") AS accepted_proposals,
       (SELECT COUNT(*) FROM conversation) AS total_conversations,
       (SELECT COUNT(*) FROM message) AS total_encrypted_messages'
);

$sdgStats = db_fetch_all(
    'SELECT sdg_goal, COUNT(*) AS cnt, COALESCE(SUM(funding_target), 0) AS total_target
     FROM event GROUP BY sdg_goal ORDER BY cnt DESC'
);

$rejectAnalytics = db_fetch_all(
    'SELECT rr.label, COUNT(*) AS cnt
     FROM proposal p
     JOIN response_reason rr ON rr.reason_id = p.response_reason_id
     WHERE p.status = "REJECTED"
     GROUP BY rr.reason_id, rr.label
     ORDER BY cnt DESC'
);
?>

<div class="page-head">
  <div>
    <h1>Overview Platform SponSort</h1>
    <p class="muted small mb-0">Pemantauan verifikasi akun, metrik proposal, analitik alasan penolakan, dan dampak SDG.</p>
  </div>
  <div class="row gap-8 wrap">
    <a href="admin.php?tab=verifications" class="btn btn-primary btn-sm">Antrean Verifikasi (<?= (int)$kpi['pending_users'] ?>)</a>
    <a href="admin.php?tab=data_management" class="btn btn-outline btn-sm">Monitor 24 Tabel DB</a>
  </div>
</div>

<div class="alert-banner alert-info mb-16">
  <strong>Batas Privasi Admin (Sesuai Company Profile &amp; Blueprint §20):</strong>
  Admin berwenang memverifikasi akun dan memantau metadata platform, namun <strong>tidak memiliki akses membaca isi pesan</strong> pada Discussion Room karena dienkripsi AES-256-GCM.
</div>

<div class="grid-4 mb-24">
  <div class="card stat-card">
    <div class="small muted">Akun Terdaftar</div>
    <div class="stat-num"><?= (int)$kpi['total_eo'] + (int)$kpi['total_cmp'] ?></div>
    <div class="small muted"><?= (int)$kpi['total_eo'] ?> EO &middot; <?= (int)$kpi['total_cmp'] ?> Company</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Menunggu Verifikasi</div>
    <div class="stat-num"><?= (int)$kpi['pending_users'] ?></div>
    <div class="small muted">Antrean review Admin</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Event &amp; Proposal</div>
    <div class="stat-num"><?= (int)$kpi['published_events'] ?> / <?= (int)$kpi['total_proposals'] ?></div>
    <div class="small muted"><?= (int)$kpi['accepted_proposals'] ?> proposal ACCEPTED</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Discussion Room (Metadata)</div>
    <div class="stat-num"><?= (int)$kpi['total_conversations'] ?></div>
    <div class="small muted"><?= (int)$kpi['total_encrypted_messages'] ?> pesan terenkripsi</div>
  </div>
</div>

<div class="split-2">
  <div class="card">
    <h3>Distribusi Event per SDG Goal</h3>
    <div class="stack mt-12">
      <?php foreach ($sdgStats as $s): ?>
        <div class="space-between small" style="padding:8px 0;border-bottom:1px solid var(--border)">
          <strong><?= e($s['sdg_goal']) ?></strong>
          <span><?= (int)$s['cnt'] ?> Event &middot; <?= format_rupiah($s['total_target']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h3>Analitik Alasan Penolakan Terstruktur (Blueprint §16)</h3>
    <?php if (empty($rejectAnalytics)): ?>
      <p class="small muted">Belum ada data penolakan proposal.</p>
    <?php else: ?>
      <div class="stack mt-12">
        <?php foreach ($rejectAnalytics as $ra): ?>
          <div class="space-between small" style="padding:8px 0;border-bottom:1px solid var(--border)">
            <span><?= e($ra['label']) ?></span>
            <span class="pill pill-rejected pill-xs"><?= (int)$ra['cnt'] ?>x</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
