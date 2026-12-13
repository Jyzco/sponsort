<?php
/**
 * Company Dashboard View (Proposal Overview, Recommended Events, 30-day Reminders)
 */
/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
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
    'SELECT p.*, e.name AS event_name, e.location AS event_location, eo.name AS eo_name, eo.logo_ref AS eo_logo
     FROM proposal p
     JOIN event e ON e.event_id = p.event_id
     JOIN event_organizer eo ON eo.user_id = e.eo_id
     WHERE p.company_id = ?
     ORDER BY FIELD(p.status, "NEW", "IN_REVIEW", "ACCEPTED", "REJECTED"), p.sent_at DESC
     LIMIT 5',
    'i',
    [$uid]
);
$savedEvents = db_fetch_all(
    'SELECT v.event_id, v.name, v.start_date, v.location, v.cover_ref, v.eo_name
     FROM saved_event s JOIN v_event_discovery v ON v.event_id = s.event_id
     WHERE s.company_id = ? ORDER BY v.start_date ASC LIMIT 4',
    'i',
    [$uid]
);
$totalIncoming = array_sum($propCounts);

$followUps = [];
foreach ($incomingProposals as $ip) {
    if ($ip['status'] === 'NEW') {
        $followUps[] = ['icon' => 'inbox', 'title' => 'Proposal baru dari ' . $ip['eo_name'], 'sub' => $ip['event_name'] . ' · ' . format_rupiah($ip['requested_amount']), 'url' => 'company.php?tab=proposals&id=' . (int)$ip['proposal_id']];
    }
}
foreach ($reminders as $rm) {
    $followUps[] = ['icon' => 'clock', 'title' => 'Ditinjau ' . (int)$rm['days_in_review'] . ' hari: ' . $rm['eo_name'], 'sub' => $rm['event_name'] . ' · beri keputusan', 'url' => 'company.php?tab=proposals&id=' . (int)$rm['proposal_id']];
}
if ($completion['percent'] < 100) {
    $followUps[] = ['icon' => 'user', 'title' => 'Lengkapi profil (' . $completion['percent'] . '%)', 'sub' => 'Belum diisi: ' . implode(', ', $completion['missing']), 'url' => 'company.php?tab=profile'];
}
$followUps = array_slice($followUps, 0, 4);
?>

<div class="page-head search-head">
  <h1>Halo, <?= e($user['name']) ?></h1>
  <form method="get" action="company.php" class="search-pill" role="search">
    <input type="hidden" name="tab" value="discover" />
    <label for="qDash" class="sr-only">Cari Event</label>
    <input type="search" id="qDash" name="q" placeholder="Cari Event, kota, atau kategori" />
    <button type="submit" aria-label="Cari"><?= icon('search', 22) ?></button>
  </form>
</div>

<div class="row-540">
  <section class="focus-card" aria-labelledby="judulTindak">
    <h2 id="judulTindak"><?= $followUps ? 'Perlu ditinjau' : 'Semua proposal sudah dijawab' ?></h2>
    <?php if ($followUps): ?>
      <p><?= count($followUps) ?> hal menunggu keputusan kamu.</p>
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
      <p>Cari Event yang cocok dengan target audiens brand kamu.</p>
      <a href="company.php?tab=discover" class="btn btn-on-blue">Cari Event</a>
    <?php endif; ?>
  </section>

  <section class="card" aria-labelledby="judulMasuk">
    <div class="card-head">
      <div>
        <h2 id="judulMasuk">Proposal masuk</h2>
        <p class="muted"><?= $totalIncoming ?> proposal dari Event Organizer.</p>
      </div>
      <a href="company.php?tab=proposals" class="btn btn-light btn-sm">Lihat Semua</a>
    </div>
    <div class="status-numbers">
      <?php foreach ([['NEW', 'new', 'Baru', 'Belum kamu buka'], ['IN_REVIEW', 'review', 'Ditinjau', 'Sedang kamu nilai'], ['ACCEPTED', 'accepted', 'Diterima', 'Lanjut ke Diskusi'], ['REJECTED', 'rejected', 'Ditolak', 'Diskusi ditutup']] as [$st, $cls, $lbl, $mean]): ?>
        <a class="status-num is-<?= $cls ?>" href="company.php?tab=proposals&amp;status=<?= $st ?>">
          <span class="status-num-label"><?= $lbl ?></span>
          <b><?= (int)$propCounts[$st] ?></b>
          <small><?= $mean ?></small>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="note mb-0">Accept berarti setuju melanjutkan pembicaraan, bukan kontrak.</p>
  </section>
</div>

<div class="row-540">
  <section class="card" aria-labelledby="judulCocok">
    <div class="card-head">
      <div>
        <h2 id="judulCocok">Event yang cocok</h2>
        <p class="muted">Diurutkan dari minat sponsorship dan kota kamu.</p>
      </div>
      <a href="company.php?tab=discover" class="btn btn-light btn-sm">Cari Event</a>
    </div>
    <?php if (empty($recommended)): ?>
      <div class="empty-state">
        <span class="empty-icon"><?= icon('calendar', 74) ?></span>
        <h3>Belum ada Event</h3>
        <p>Event yang dipublikasikan EO terverifikasi muncul di sini.</p>
      </div>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($recommended as $ev): ?>
          <a class="list-row" href="company.php?tab=discover&amp;event_id=<?= (int)$ev['event_id'] ?>">
            <?= date_stack($ev['start_date']) ?>
            <?= event_thumb('sm', $ev) ?>
            <div class="list-row-main"><b><?= e($ev['name']) ?></b><span><?= e($ev['eo_name']) ?> · <?= e($ev['location']) ?></span></div>
            <span class="pill pill-info pill-xs"><?= (int)$ev['match_score'] ?>% cocok</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="card" aria-labelledby="judulSimpan">
    <div class="card-head">
      <div>
        <h2 id="judulSimpan">Event tersimpan</h2>
        <p class="muted"><?= (int)($savedRow['cnt'] ?? 0) ?> Event. Hanya kamu yang bisa melihat daftar ini.</p>
      </div>
      <a href="company.php?tab=saved" class="btn btn-light btn-sm">Lihat Semua</a>
    </div>
    <?php if (empty($savedEvents)): ?>
      <div class="empty-state">
        <span class="empty-icon"><?= icon('bookmark', 74) ?></span>
        <h3>Belum ada Event tersimpan</h3>
        <p>Simpan Event yang menarik supaya mudah dibuka lagi.</p>
        <a href="company.php?tab=discover" class="btn btn-primary btn-empty">Cari Event</a>
      </div>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($savedEvents as $sv): ?>
          <a class="list-row" href="company.php?tab=discover&amp;event_id=<?= (int)$sv['event_id'] ?>">
            <?= date_stack($sv['start_date']) ?>
            <?= event_thumb('sm', $sv) ?>
            <div class="list-row-main"><b><?= e($sv['name']) ?></b><span><?= e($sv['eo_name']) ?> · <?= e($sv['location']) ?></span></div>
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
      <p class="muted">Membuka PDF mengubah status Baru menjadi Ditinjau.</p>
    </div>
    <div class="row gap-8 wrap">
      <a href="report.php?type=unresponded" target="_blank" rel="noopener" class="btn btn-light btn-sm"><?= icon('printer', 18) ?>Cetak Belum Direspons</a>
      <a href="company.php?tab=proposals" class="btn btn-light btn-sm">Lihat Semua</a>
    </div>
  </div>
  <?php if (empty($incomingProposals)): ?>
    <div class="empty-state">
      <span class="empty-icon"><?= icon('inbox', 74) ?></span>
      <h3>Belum ada proposal masuk</h3>
      <p>Proposal dari Event Organizer akan muncul di sini.</p>
    </div>
  <?php else: ?>
    <div class="list-rows">
      <?php foreach ($incomingProposals as $p): ?>
        <a class="list-row" href="company.php?tab=proposals&amp;id=<?= (int)$p['proposal_id'] ?>">
          <?= entity_avatar($p['eo_name'], $p['eo_logo'] ?? null) ?>
          <div class="list-row-main"><b><?= e($p['event_name']) ?></b><span><?= e($p['eo_name']) ?> · <?= format_rupiah($p['requested_amount']) ?></span></div>
          <div class="list-row-end"><span class="small muted hide-sm"><?= e(format_date_id($p['sent_at'])) ?></span><?= status_badge($p['status']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
