<?php
// View dashboard EO: kelengkapan profil, statistik event, proposal, dan izin partner.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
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
  'SELECT p.*, e.name AS event_name, cmp.name AS company_name, cmp.location AS company_location, cmp.logo_ref AS company_logo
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

$activeEvents = db_fetch_all(
  'SELECT e.event_id, e.name, e.start_date, e.location, e.cover_ref,
            (SELECT COUNT(*) FROM proposal p WHERE p.event_id = e.event_id) AS prop_count
     FROM event e
     WHERE e.eo_id = ? AND e.event_status = "PUBLISHED" AND e.end_date >= CURDATE()
     ORDER BY e.start_date ASC LIMIT 4',
  'i',
  [$uid]
);

$savedCompanies = db_fetch_all(
  'SELECT c.user_id, c.name, c.location, c.logo_ref, i.name AS industry
     FROM saved_company s
     JOIN company c ON c.user_id = s.company_id
     JOIN industry i ON i.industry_id = c.industry_id
     WHERE s.eo_id = ? ORDER BY s.saved_at DESC LIMIT 4',
  'i',
  [$uid]
);

$interestConvs = db_fetch_all(
  'SELECT cv.conversation_id, e.name AS event_name, c.name AS company_name
     FROM conversation cv
     JOIN event e ON e.event_id = cv.event_id
     JOIN company c ON c.user_id = cv.company_id
     WHERE e.eo_id = ? AND cv.source = "INTEREST" AND cv.state = "OPEN"
       AND NOT EXISTS (SELECT 1 FROM message m WHERE m.conversation_id = cv.conversation_id AND m.sender_id = ?)
     ORDER BY cv.created_at DESC LIMIT 2',
  'ii',
  [$uid, $uid]
);
?>

<div class="page-head">
  <div>
    <h1>Halo, <?= e($user['name']) ?></h1>
    <p>Pantau Event aktif, status proposal, dan hal yang perlu kamu tindak lanjuti.</p>
  </div>
  <div class="row gap-12 dash-actions">
    <a href="eo.php?tab=discover" class="btn btn-light"><?= icon('search', 20) ?>Cari Company</a>
    <a href="eo.php?tab=events&amp;new=1" class="btn btn-primary"><?= icon('plus', 20) ?>Buat Event</a>
  </div>
</div>

<?php
$followUps = [];
if ($completion['percent'] < 100) {
  $followUps[] = ['icon' => 'user', 'title' => 'Lengkapi profil (' . $completion['percent'] . '%)', 'sub' => 'Belum diisi: ' . implode(', ', $completion['missing']), 'url' => 'eo.php?tab=profile'];
}
if ((int)($pendingPartnerRow['cnt'] ?? 0) > 0) {
  $followUps[] = ['icon' => 'award', 'title' => (int)$pendingPartnerRow['cnt'] . ' permintaan Partner Kami', 'sub' => 'Company menunggu izin menampilkan Event kamu', 'url' => 'eo.php?tab=partner_approvals'];
}
foreach ($reminders as $rm) {
  $followUps[] = ['icon' => 'clock', 'title' => 'Ditinjau ' . (int)$rm['days_in_review'] . ' hari: ' . $rm['company_name'], 'sub' => $rm['event_name'] . ' · sapa lewat Diskusi', 'url' => 'eo.php?tab=proposals&id=' . (int)$rm['proposal_id']];
}
foreach ($interestConvs as $ic) {
  $followUps[] = ['icon' => 'message', 'title' => $ic['company_name'] . ' tertarik', 'sub' => $ic['event_name'] . ' · balas di Diskusi', 'url' => 'eo.php?tab=messages&conv=' . (int)$ic['conversation_id']];
}
$followUps = array_slice($followUps, 0, 4);
?>

<div class="row-540">
  <section class="focus-card" aria-labelledby="judulTindak">
    <h2 id="judulTindak"><?= $followUps ? 'Perlu ditindaklanjuti' : 'Semua sudah beres' ?></h2>
    <?php if ($followUps): ?>
      <p><?= count($followUps) ?> hal menunggu kamu hari ini.</p>
      <div class="stack" style="gap:8px">
        <?php foreach ($followUps as $f): ?>
          <a class="follow-row" href="<?= e($f['url']) ?>">
            <?= icon($f['icon'], 22) ?>
            <div><b><?= e($f['title']) ?></b><span><?= e($f['sub']) ?></span></div>
            <?= icon('chevron-right', 20) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p>Tidak ada proposal yang tertahan. Cari Company baru untuk Event aktifmu.</p>
      <a href="eo.php?tab=discover" class="btn btn-on-blue">Cari Company</a>
    <?php endif; ?>
  </section>

  <section class="card" aria-labelledby="judulPerjalanan">
    <div class="card-head">
      <div>
        <h2 id="judulPerjalanan">Perjalanan proposal</h2>
        <p class="muted"><?= $totalProps ?> proposal terkirim. Warna menunjukkan status setiap proposal sekarang.</p>
      </div>
      <a href="eo.php?tab=proposals" class="btn btn-light btn-sm">Lihat Semua</a>
    </div>
    <div class="status-numbers">
      <?php foreach ([['NEW', 'new', 'Baru', 'Belum dibuka Company'], ['IN_REVIEW', 'review', 'Ditinjau', 'Sedang dinilai'], ['ACCEPTED', 'accepted', 'Diterima', 'Lanjut ke Diskusi'], ['REJECTED', 'rejected', 'Ditolak', 'Lihat alasannya']] as [$st, $cls, $lbl, $mean]): ?>
        <a class="status-num is-<?= $cls ?>" href="eo.php?tab=proposals&amp;status=<?= $st ?>">
          <span class="status-num-label"><?= $lbl ?></span>
          <b><?= (int)$propCounts[$st] ?></b>
          <small><?= $mean ?></small>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="note mb-0">Diterima berarti Company setuju melanjutkan pembicaraan, bukan kontrak.</p>
  </section>
</div>

<div class="row-540">
  <section class="card" aria-labelledby="judulEvent">
    <div class="card-head">
      <div>
        <h2 id="judulEvent">Event aktif</h2>
        <p class="muted"><?= (int)($evStats['active_upcoming'] ?? 0) ?> dipublikasikan dari <?= (int)($evStats['total_events'] ?? 0) ?> Event</p>
      </div>
      <a href="eo.php?tab=events" class="btn btn-light btn-sm">Event Saya</a>
    </div>
    <?php if (empty($activeEvents)): ?>
      <div class="empty-state">
        <span class="empty-icon"><?= icon('calendar', 74) ?></span>
        <h3>Belum ada Event aktif</h3>
        <p>Buat Event supaya Company bisa menemukannya.</p>
        <a href="eo.php?tab=events&amp;new=1" class="btn btn-primary btn-empty">Buat Event</a>
      </div>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($activeEvents as $ev): ?>
          <a class="list-row" href="eo.php?tab=events&amp;edit=<?= (int)$ev['event_id'] ?>">
            <?= date_stack($ev['start_date']) ?>
            <?= event_thumb('sm', $ev) ?>
            <div class="list-row-main"><b><?= e($ev['name']) ?></b><span><?= e($ev['location']) ?> · <?= (int)$ev['prop_count'] ?> proposal</span></div>
            <?= icon('chevron-right', 20, 'muted') ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="card" aria-labelledby="judulSimpan">
    <div class="card-head">
      <div>
        <h2 id="judulSimpan">Company tersimpan</h2>
        <p class="muted">Hanya kamu yang bisa melihat daftar ini.</p>
      </div>
      <a href="eo.php?tab=saved" class="btn btn-light btn-sm">Lihat Semua</a>
    </div>
    <?php if (empty($savedCompanies)): ?>
      <div class="empty-state">
        <span class="empty-icon"><?= icon('bookmark', 74) ?></span>
        <h3>Belum ada Company tersimpan</h3>
        <p>Simpan Company yang cocok supaya mudah dibuka lagi.</p>
        <a href="eo.php?tab=discover" class="btn btn-primary btn-empty">Cari Company</a>
      </div>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($savedCompanies as $sc): ?>
          <a class="list-row" href="eo.php?tab=discover&amp;company_id=<?= (int)$sc['user_id'] ?>">
            <?= entity_avatar($sc['name'], $sc['logo_ref']) ?>
            <div class="list-row-main"><b><?= e($sc['name']) ?></b><span><?= e($sc['industry']) ?> · <?= e($sc['location']) ?></span></div>
            <?= icon('chevron-right', 20, 'muted') ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="card" aria-labelledby="judulTerbaru">
  <div class="card-head">
    <div>
      <h2 id="judulTerbaru">Proposal terbaru</h2>
      <p class="muted">Tanda dilihat muncul saat Company membuka PDF kamu.</p>
    </div>
    <div class="row gap-8 wrap">
      <a href="report.php?type=unresponded" target="_blank" rel="noopener" class="btn btn-light btn-sm"><?= icon('printer', 18) ?>Cetak Belum Direspons</a>
      <a href="eo.php?tab=proposals" class="btn btn-light btn-sm">Lihat Semua</a>
    </div>
  </div>
  <?php if (empty($recentProposals)): ?>
    <div class="empty-state">
      <span class="empty-icon"><?= icon('send', 74) ?></span>
      <h3>Belum ada proposal</h3>
      <p>Cari Company yang cocok, lalu kirim proposal PDF untuk Event kamu.</p>
      <a href="eo.php?tab=discover" class="btn btn-primary btn-empty">Cari Company</a>
    </div>
  <?php else: ?>
    <div class="list-rows">
      <?php foreach ($recentProposals as $p): ?>
        <a class="list-row" href="eo.php?tab=proposals&amp;id=<?= (int)$p['proposal_id'] ?>">
          <?= entity_avatar($p['company_name'], $p['company_logo']) ?>
          <div class="list-row-main">
            <b><?= e($p['company_name']) ?></b>
            <span><?= e($p['event_name']) ?> · <?= format_rupiah($p['requested_amount']) ?></span>
          </div>
          <div class="list-row-end">
            <span class="small muted hide-sm"><?= $p['opened_at'] ? 'Dilihat ' . e(format_date_id($p['opened_at'])) : 'Belum dibuka' ?></span>
            <?= status_badge($p['status']) ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>