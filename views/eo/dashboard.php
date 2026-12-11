<?php
/**
 * EO Dashboard View (Physical Design T11 + Proposal Status & Viewed Indicators)
 */
$uid = (int)$user['user_id'];
$completion = calculate_profile_completion($user['profile']);

$evStats = db_fetch_one(
    'SELECT
       COUNT(*) AS total_events,
       SUM(event_status = "PUBLISHED") AS published_events,
       SUM(event_status = "PUBLISHED" AND end_date >= CURDATE()) AS active_upcoming
     FROM event WHERE eo_id = ?',
    'i',
    [$uid]
);

$propSummaryRows = db_fetch_all(
    'SELECT status, SUM(total_count) AS cnt FROM v_proposal_summary WHERE eo_id = ? GROUP BY status',
    'i',
    [$uid]
);
$propCounts = ['NEW' => 0, 'IN_REVIEW' => 0, 'ACCEPTED' => 0, 'REJECTED' => 0];
foreach ($propSummaryRows as $r) {
    $propCounts[$r['status']] = (int)$r['cnt'];
}
$totalProps = array_sum($propCounts);

$savedCmpRow = db_fetch_one('SELECT COUNT(*) AS cnt FROM saved_company WHERE eo_id = ?', 'i', [$uid]);
$pendingPartnerRow = db_fetch_one(
    'SELECT COUNT(*) AS cnt FROM partner_display_approval a
     JOIN proposal p ON p.proposal_id = a.proposal_id
     JOIN event e ON e.event_id = p.event_id
     WHERE e.eo_id = ? AND a.status = "PENDING"',
    'i',
    [$uid]
);

$recentProposals = db_fetch_all(
    'SELECT p.*, e.name AS event_name, cmp.name AS company_name, cmp.location AS company_location
     FROM proposal p
     JOIN event e ON e.event_id = p.event_id
     JOIN company cmp ON cmp.user_id = p.company_id
     WHERE e.eo_id = ?
     ORDER BY p.sent_at DESC
     LIMIT 6',
    'i',
    [$uid]
);

$reminders = db_fetch_all('SELECT * FROM v_reminder_candidates WHERE eo_id = ?', 'i', [$uid]);
?>

<div class="page-head">
  <div>
    <h1>Halo, <?= e($user['name']) ?></h1>
    <p class="muted small mb-0">Ringkasan event aktif, status proposal PDF, indikator dilihat Company, dan Discussion Room.</p>
  </div>
  <div class="row gap-8 wrap">
    <a href="eo.php?tab=events&new=1" class="btn btn-primary btn-sm">+ Buat Event Baru</a>
    <a href="eo.php?tab=discover" class="btn btn-outline btn-sm">Cari Company Sponsor</a>
  </div>
</div>

<?php if ($completion['percent'] < 100): ?>
  <div class="alert-banner alert-info mb-16">
    <div>
      <strong>Kelengkapan Profil <?= $completion['percent'] ?>%</strong> — Lengkapi <?= e(implode(', ', $completion['missing'])) ?> agar Company lebih yakin dengan kredibilitas EO Anda.
    </div>
    <a href="eo.php?tab=profile" class="btn btn-outline btn-sm">Lengkapi Profil</a>
  </div>
<?php endif; ?>

<?php if (!empty($reminders)): ?>
  <div class="alert-banner alert-warn mb-16">
    <div>
      <strong>Reminder 30+ Hari (IN_REVIEW):</strong> Terdapat <?= count($reminders) ?> proposal yang sudah ditinjau lebih dari 30 hari tanpa keputusan final. Anda dapat menindaklanjuti dengan sopan lewat Discussion Room.
    </div>
    <a href="report.php?type=unresponded" target="_blank" class="btn btn-outline btn-sm">Cetak Laporan</a>
  </div>
<?php endif; ?>

<div class="grid-4 mb-24">
  <div class="card stat-card">
    <div class="small muted">Event Dipublikasikan</div>
    <div class="stat-num"><?= (int)($evStats['published_events'] ?? 0) ?></div>
    <div class="small muted">dari <?= (int)($evStats['total_events'] ?? 0) ?> total event</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Total Proposal Terkirim</div>
    <div class="stat-num"><?= $totalProps ?></div>
    <div class="small muted"><?= $propCounts['NEW'] ?> New &middot; <?= $propCounts['IN_REVIEW'] ?> In Review</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Proposal Disetujui (ACCEPTED)</div>
    <div class="stat-num"><?= $propCounts['ACCEPTED'] ?></div>
    <div class="small muted"><?= $propCounts['REJECTED'] ?> Rejected</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Company Tersimpan (Privat)</div>
    <div class="stat-num"><?= (int)($savedCmpRow['cnt'] ?? 0) ?></div>
    <div class="small muted"><?= (int)($pendingPartnerRow['cnt'] ?? 0) ?> izin Partner Kami pending</div>
  </div>
</div>

<div class="card">
  <div class="space-between mb-12">
    <h3 class="mb-0">Proposal Terkirim Terbaru</h3>
    <div class="row gap-8">
      <a href="report.php?type=unresponded" target="_blank" class="btn btn-outline btn-sm">Cetak Proposal Belum Direspons</a>
      <a href="eo.php?tab=proposals" class="btn btn-outline btn-sm">Lihat Semua</a>
    </div>
  </div>
  <?php if (empty($recentProposals)): ?>
    <p class="muted small mb-0">Belum ada proposal yang dikirim. Buka menu <strong>Cari Company</strong> untuk mengajukan proposal PDF.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Event</th>
            <th>Perusahaan Tujuan</th>
            <th>Nominal Diajukan</th>
            <th>Status &amp; Indikator Dilihat</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentProposals as $p): $b = proposal_status_badge($p['status']); ?>
            <tr>
              <td>
                <strong><?= e($p['event_name']) ?></strong>
                <div class="small muted"><?= format_date_id($p['sent_at']) ?></div>
              </td>
              <td>
                <strong><?= e($p['company_name']) ?></strong>
                <div class="small muted"><?= e($p['company_location']) ?></div>
              </td>
              <td class="mono"><?= format_rupiah($p['requested_amount']) ?></td>
              <td>
                <span class="pill <?= e($b['class']) ?> pill-xs"><?= e($b['label']) ?></span>
                <div class="small muted mt-4">
                  <?= $p['opened_at'] ? '&#128065; Dilihat Company ' . format_date_id($p['opened_at'], true) : 'Belum dibuka Company' ?>
                </div>
              </td>
              <td class="text-right">
                <a href="eo.php?tab=proposals&id=<?= (int)$p['proposal_id'] ?>" class="btn btn-outline btn-sm">Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
