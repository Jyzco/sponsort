<?php
/**
 * Company Dashboard View (Proposal Overview, Recommended Events, 30-day Reminders)
 */
$uid = (int)$user['user_id'];
$completion = calculate_profile_completion($user['profile']);

$propSummaryRows = db_fetch_all(
    'SELECT status, SUM(total_count) AS cnt FROM v_proposal_summary WHERE company_id = ? GROUP BY status',
    'i',
    [$uid]
);
$propCounts = ['NEW' => 0, 'IN_REVIEW' => 0, 'ACCEPTED' => 0, 'REJECTED' => 0];
foreach ($propSummaryRows as $r) {
    $propCounts[$r['status']] = (int)$r['cnt'];
}

$savedRow = db_fetch_one('SELECT COUNT(*) AS cnt FROM saved_event WHERE company_id = ?', 'i', [$uid]);
$reminders = db_fetch_all('SELECT * FROM v_reminder_candidates WHERE company_id = ?', 'i', [$uid]);

$companyInterests = array_column(
    db_fetch_all(
        'SELECT si.name FROM company_interest ci JOIN sponsorship_interest si ON si.interest_id = ci.interest_id WHERE ci.company_id = ?',
        'i',
        [$uid]
    ),
    'name'
);

$publishedEvents = db_fetch_all(
    'SELECT v.*,
            GROUP_CONCAT(DISTINCT ec.name SEPARATOR "||") AS cat_list,
            GROUP_CONCAT(DISTINCT ta.name SEPARATOR "||") AS aud_list
     FROM v_event_discovery v
     LEFT JOIN event_event_category eec ON eec.event_id = v.event_id
     LEFT JOIN event_category ec ON ec.category_id = eec.category_id
     LEFT JOIN event_target_audience eta ON eta.event_id = v.event_id
     LEFT JOIN target_audience ta ON ta.audience_id = eta.audience_id
     WHERE v.event_status = "PUBLISHED" AND v.eo_verification_status = "VERIFIED"
     GROUP BY v.event_id'
);

$scoredEvents = [];
foreach ($publishedEvents as $ev) {
    $cats = $ev['cat_list'] ? explode('||', $ev['cat_list']) : [];
    $auds = $ev['aud_list'] ? explode('||', $ev['aud_list']) : [];
    $ev['match_score'] = compute_event_match_score($cats, $auds, $ev['location'], $companyInterests, (string)($user['location'] ?? ''));
    $ev['cats_display'] = implode(', ', $cats);
    $scoredEvents[] = $ev;
}
usort($scoredEvents, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
$recommended = array_slice($scoredEvents, 0, 3);

$incomingProposals = db_fetch_all(
    'SELECT p.*, e.name AS event_name, e.location AS event_location, eo.name AS eo_name
     FROM proposal p
     JOIN event e ON e.event_id = p.event_id
     JOIN event_organizer eo ON eo.user_id = e.eo_id
     WHERE p.company_id = ?
     ORDER BY FIELD(p.status, "NEW", "IN_REVIEW", "ACCEPTED", "REJECTED"), p.sent_at DESC
     LIMIT 5',
    'i',
    [$uid]
);
?>

<div class="page-head">
  <div>
    <h1>Halo, <?= e($user['name']) ?></h1>
    <p class="muted small mb-0">Ringkasan proposal masuk, rekomendasi event paling selaras dengan profil brand Anda, dan ruang diskusi.</p>
  </div>
  <div class="row gap-8 wrap">
    <a href="company.php?tab=discover" class="btn btn-primary btn-sm">Jelajahi Semua Event</a>
    <a href="company.php?tab=proposals" class="btn btn-outline btn-sm">Tinjau Proposal Masuk</a>
  </div>
</div>

<?php if ($completion['percent'] < 100): ?>
  <div class="alert-banner alert-info mb-16">
    <div>
      <strong>Kelengkapan Profil <?= $completion['percent'] ?>%</strong> — Lengkapi <?= e(implode(', ', $completion['missing'])) ?> agar EO lebih mudah mengenal brand Anda.
    </div>
    <a href="company.php?tab=profile" class="btn btn-outline btn-sm">Lengkapi Profil</a>
  </div>
<?php endif; ?>

<?php if (!empty($reminders)): ?>
  <div class="alert-banner alert-warn mb-16">
    <div>
      <strong>Pengingat Tinjauan (30+ Hari):</strong> Ada <?= count($reminders) ?> proposal berstatus <code>IN_REVIEW</code> lebih dari 30 hari:
      <?php foreach ($reminders as $rm): ?>
        <a href="company.php?tab=proposals&id=<?= (int)$rm['proposal_id'] ?>" class="strong text-primary"><?= e($rm['event_name']) ?> (<?= (int)$rm['days_in_review'] ?> hari)</a>
      <?php endforeach; ?>
    </div>
    <a href="report.php?type=unresponded" target="_blank" class="btn btn-outline btn-sm">Lihat Daftar</a>
  </div>
<?php endif; ?>

<div class="grid-4 mb-24">
  <div class="card stat-card">
    <div class="small muted">Proposal Baru (NEW)</div>
    <div class="stat-num"><?= $propCounts['NEW'] ?></div>
    <div class="small muted">Menunggu dibuka</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Sedang Ditinjau (IN_REVIEW)</div>
    <div class="stat-num"><?= $propCounts['IN_REVIEW'] ?></div>
    <div class="small muted">Siap diputuskan Accept/Reject</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Disetujui (ACCEPTED)</div>
    <div class="stat-num"><?= $propCounts['ACCEPTED'] ?></div>
    <div class="small muted"><?= $propCounts['REJECTED'] ?> ditolak</div>
  </div>
  <div class="card stat-card">
    <div class="small muted">Event Tersimpan (Privat)</div>
    <div class="stat-num"><?= (int)($savedRow['cnt'] ?? 0) ?></div>
    <div class="small muted">Bookmark pribadi Anda</div>
  </div>
</div>

<div class="card mb-24">
  <div class="space-between mb-12">
    <div>
      <h3 class="mb-0">Rekomendasi Event untuk <?= e($user['name']) ?></h3>
      <span class="small muted">Dihitung otomatis dari kecocokan kategori event, target audiens, dan kota dengan preferensi Anda.</span>
    </div>
    <a href="company.php?tab=discover" class="btn btn-outline btn-sm">Lihat Semua &rarr;</a>
  </div>
  <div class="grid-3">
    <?php foreach ($recommended as $ev): ?>
      <div class="card card-soft">
        <div class="space-between gap-8">
          <span class="pill pill-accepted pill-xs"><?= (int)$ev['match_score'] ?>% Match</span>
          <span class="pill pill-info pill-xs"><?= e($ev['sponsorship_mode']) ?></span>
        </div>
        <h3 class="mt-8 mb-0"><?= e($ev['name']) ?></h3>
        <div class="small muted mt-4"><?= e($ev['eo_name']) ?> &middot; <?= e($ev['location']) ?></div>
        <div class="small muted mt-4"><?= format_date_id($ev['start_date']) ?> &middot; Target <?= format_rupiah($ev['funding_target']) ?></div>
        <div class="small mt-8"><span class="pill pill-sdg pill-xs"><?= e($ev['sdg_goal']) ?></span></div>
        <a href="company.php?tab=discover&event_id=<?= (int)$ev['event_id'] ?>" class="btn btn-primary btn-sm w-full mt-12">Lihat Detail Event</a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="space-between mb-12">
    <h3 class="mb-0">Proposal Masuk Terbaru</h3>
    <a href="company.php?tab=proposals" class="btn btn-outline btn-sm">Kelola Semua Proposal</a>
  </div>
  <?php if (empty($incomingProposals)): ?>
    <p class="muted small mb-0">Belum ada proposal masuk dari Event Organizer.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Event &amp; Penyelenggara</th>
            <th>Nominal Diajukan</th>
            <th>Status</th>
            <th>Dikirim</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($incomingProposals as $p): $b = proposal_status_badge($p['status']); ?>
            <tr>
              <td>
                <strong><?= e($p['event_name']) ?></strong>
                <div class="small muted"><?= e($p['eo_name']) ?> &middot; <?= e($p['event_location']) ?></div>
              </td>
              <td class="mono"><?= format_rupiah($p['requested_amount']) ?></td>
              <td><span class="pill <?= e($b['class']) ?> pill-xs"><?= e($b['label']) ?></span></td>
              <td class="small muted"><?= format_date_id($p['sent_at']) ?></td>
              <td class="text-right">
                <a href="company.php?tab=proposals&id=<?= (int)$p['proposal_id'] ?>" class="btn btn-primary btn-sm">
                  <?= $p['status'] === 'NEW' ? 'Buka & Tinjau' : 'Detail' ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
