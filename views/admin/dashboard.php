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
    <h1>Ringkasan platform</h1>
    <p>Verifikasi akun, angka proposal, alasan penolakan, dan sebaran SDG.</p>
  </div>
  <div class="row gap-12 wrap">
    <a href="admin.php?tab=data_management" class="btn btn-light"><?= icon('database', 20) ?>Data Management</a>
    <a href="admin.php?tab=verifications" class="btn btn-primary"><?= icon('shield-check', 20) ?>Verifikasi Akun (<?= (int)$kpi['pending_users'] ?>)</a>
  </div>
</div>

<div class="note"><?= icon('lock', 18) ?> Admin memverifikasi akun dan memantau metadata, tetapi tidak bisa membaca isi Diskusi karena pesan dienkripsi.</div>

<section class="card" aria-labelledby="judulAngkaAdmin">
  <h2 id="judulAngkaAdmin" class="sr-only">Angka platform</h2>
  <div class="status-numbers">
    <a class="status-num is-new" href="admin.php?tab=data_management">
      <span class="status-num-label">Akun terdaftar</span>
      <b><?= (int)$kpi['total_eo'] + (int)$kpi['total_cmp'] ?></b>
      <small><?= (int)$kpi['total_eo'] ?> EO · <?= (int)$kpi['total_cmp'] ?> Company</small>
    </a>
    <a class="status-num is-review" href="admin.php?tab=verifications">
      <span class="status-num-label">Menunggu verifikasi</span>
      <b><?= (int)$kpi['pending_users'] ?></b>
      <small>Perlu ditinjau Admin</small>
    </a>
    <div class="status-num is-accepted">
      <span class="status-num-label">Event / Proposal</span>
      <b><?= (int)$kpi['published_events'] ?> / <?= (int)$kpi['total_proposals'] ?></b>
      <small><?= (int)$kpi['accepted_proposals'] ?> proposal diterima</small>
    </div>
    <div class="status-num is-rejected">
      <span class="status-num-label">Diskusi</span>
      <b><?= (int)$kpi['total_conversations'] ?></b>
      <small><?= (int)$kpi['total_encrypted_messages'] ?> pesan terenkripsi</small>
    </div>
  </div>
</section>

<div class="row-540 row-even">
  <section class="card" aria-labelledby="judulSdgAdmin">
    <div class="card-head">
      <h2 id="judulSdgAdmin">Event per SDG</h2>
      <a href="sdg.php" class="btn btn-light btn-sm">Dampak SDG</a>
    </div>
    <?php if (empty($sdgStats)): ?>
      <p class="muted mb-0">Belum ada Event.</p>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($sdgStats as $s): ?>
          <div class="list-row">
            <span class="thumb thumb-sm"><?= icon('leaf', 20) ?></span>
            <div class="list-row-main"><b><?= e($s['sdg_goal']) ?></b><span><?= format_rupiah($s['total_target']) ?> target dana</span></div>
            <span class="pill pill-info pill-xs"><?= (int)$s['cnt'] ?> Event</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="card" aria-labelledby="judulTolakAdmin">
    <h2 id="judulTolakAdmin">Alasan penolakan</h2>
    <p class="muted">Alasan yang paling sering dipilih Company saat menolak proposal.</p>
    <?php if (empty($rejectAnalytics)): ?>
      <p class="muted mb-0">Belum ada proposal yang ditolak.</p>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($rejectAnalytics as $ra): ?>
          <div class="list-row">
            <div class="list-row-main"><b><?= e($ra['label']) ?></b></div>
            <span class="badge badge-rejected"><?= (int)$ra['cnt'] ?>×</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
