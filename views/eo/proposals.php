<?php
// View daftar proposal terkirim oleh EO, detail status respons, dan link cetak bukti.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];
$statusFilter = $_GET['status'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);

$where = ['e.eo_id = ?'];
$types = 'i';
$params = [$uid];

if (in_array($statusFilter, ['NEW', 'IN_REVIEW', 'ACCEPTED', 'REJECTED'], true)) {
  $where[] = 'p.status = ?';
  $types .= 's';
  $params[] = $statusFilter;
}

$proposals = db_fetch_all(
  'SELECT p.*, e.name AS event_name, e.location AS event_location, e.cover_ref AS event_cover_ref,
            cmp.name AS company_name, cmp.location AS company_location, cmp.logo_ref AS company_logo,
            rr.label AS reason_label,
            c.conversation_id, c.state AS conv_state
     FROM proposal p
     JOIN event e ON e.event_id = p.event_id
     JOIN company cmp ON cmp.user_id = p.company_id
     LEFT JOIN response_reason rr ON rr.reason_id = p.response_reason_id
     LEFT JOIN conversation c ON c.proposal_id = p.proposal_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.sent_at DESC',
  $types,
  $params
);

$detail = null;
foreach ($proposals as $p) {
  if ((int)$p['proposal_id'] === $selectedId) {
    $detail = $p;
    break;
  }
}
$statusCounts = ['NEW' => 0, 'IN_REVIEW' => 0, 'ACCEPTED' => 0, 'REJECTED' => 0];
foreach (db_fetch_all('SELECT p.status, COUNT(*) AS n FROM proposal p JOIN event e ON e.event_id = p.event_id WHERE e.eo_id = ? GROUP BY p.status', 'i', [$uid]) as $r) {
  $statusCounts[$r['status']] = (int)$r['n'];
}
$statusLabels = ['NEW' => 'Baru', 'IN_REVIEW' => 'Ditinjau', 'ACCEPTED' => 'Diterima', 'REJECTED' => 'Ditolak'];
?>

<?php if ($detail): ?>
  <a href="eo.php?tab=proposals" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Proposal</a>
  <div class="page-head">
    <div>
      <h1><?= e($detail['company_name']) ?></h1>
      <p>Proposal untuk <?= e($detail['event_name']) ?></p>
    </div>
  </div>

  <div class="layout-aside">
    <section class="card" aria-label="Detail proposal">
      <?= status_bar($detail['status']) ?>
      <ol class="timeline" aria-label="Riwayat proposal">
        <li class="done"><span class="tl-dot"><?= icon('send', 16) ?></span>
          <div><b>Dikirim</b><span><?= e(format_date_id($detail['sent_at'], true)) ?></span></div>
        </li>
        <li class="<?= $detail['opened_at'] ? 'done' : '' ?>"><span class="tl-dot"><?= icon('eye', 16) ?></span>
          <div><b>Dilihat Company</b><span><?= $detail['opened_at'] ? e(format_date_id($detail['opened_at'], true)) : 'Belum dibuka' ?></span></div>
        </li>
        <li class="<?= $detail['responded_at'] ? 'done' : '' ?>"><span class="tl-dot"><?= icon('check', 16) ?></span>
          <div><b>Direspons</b><span><?= $detail['responded_at'] ? e(format_date_id($detail['responded_at'], true)) : 'Menunggu keputusan' ?></span></div>
        </li>
      </ol>

      <?php if ($detail['status'] === 'ACCEPTED' || $detail['status'] === 'REJECTED'): ?>
        <div class="form-section">
          <h2><?= $detail['status'] === 'ACCEPTED' ? 'Alasan diterima' : 'Alasan ditolak' ?></h2>
          <p class="mb-0"><?= e($detail['reason_label'] ?: '-') ?></p>
          <?php if (!empty($detail['response_note'])): ?><p class="muted mt-8 mb-0">“<?= e($detail['response_note']) ?>”</p><?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($detail['proposal_message'])): ?>
        <div class="form-section">
          <h2>Pesan pengantar</h2>
          <p class="mb-0"><?= nl2br(e($detail['proposal_message'])) ?></p>
        </div>
      <?php endif; ?>

      <div class="form-section">
        <h2>File proposal</h2>
        <div class="list-row" style="padding:0;border:0">
          <span class="thumb thumb-sm"><?= icon('file', 22) ?></span>
          <div class="list-row-main"><b><?= e($detail['document_name']) ?></b><span><?= format_rupiah($detail['requested_amount']) ?> diajukan</span></div>
          <a href="file.php?type=proposal&amp;id=<?= (int)$detail['proposal_id'] ?>" target="_blank" rel="noopener" class="btn btn-light btn-sm">Buka</a>
          <a href="file.php?type=proposal&amp;id=<?= (int)$detail['proposal_id'] ?>&amp;download=1" class="btn-icon" aria-label="Unduh PDF"><?= icon('download', 20) ?></a>
        </div>
      </div>

      <div class="form-section">
        <h2>Event</h2>
        <div class="list-row" style="padding:0;border:0">
          <?= event_thumb('', ['name' => $detail['event_name'], 'cover_ref' => $detail['event_cover_ref'] ?? null]) ?>
          <div class="list-row-main"><b><?= e($detail['event_name']) ?></b><span><?= e($detail['event_location']) ?></span></div>
        </div>
      </div>
    </section>

    <aside class="stack" style="gap:20px">
      <?php if ($detail['status'] === 'ACCEPTED'): ?>
        <section class="focus-card" aria-labelledby="judulLanjut">
          <h2 id="judulLanjut">Lanjutkan pembicaraan</h2>
          <p>Company setuju melanjutkan. Bahas detail kerja sama di Diskusi.</p>
          <?php if (!empty($detail['conversation_id'])): ?>
            <a href="eo.php?tab=messages&amp;conv=<?= (int)$detail['conversation_id'] ?>" class="btn btn-on-blue w-full"><?= icon('message', 20) ?>Buka Diskusi</a>
          <?php endif; ?>
          <a href="report.php?type=agreement_summary&amp;id=<?= (int)$detail['proposal_id'] ?>" target="_blank" rel="noopener" class="btn btn-ghost-light w-full">Ringkasan Kesepakatan</a>
        </section>
      <?php elseif ($detail['status'] === 'IN_REVIEW'): ?>
        <section class="focus-card" aria-labelledby="judulLanjut">
          <h2 id="judulLanjut">Company sedang menilai</h2>
          <p>Proposal sudah dibuka. Kamu akan mendapat notifikasi saat Company memberi keputusan.</p>
          <?php if (!empty($detail['conversation_id'])): ?>
            <a href="eo.php?tab=messages&amp;conv=<?= (int)$detail['conversation_id'] ?>" class="btn btn-on-blue w-full">Buka Diskusi</a>
          <?php endif; ?>
        </section>
      <?php else: ?>
        <section class="card" aria-labelledby="judulLanjut">
          <h2 id="judulLanjut"><?= $detail['status'] === 'NEW' ? 'Menunggu dibuka' : 'Cari Company lain' ?></h2>
          <p class="muted"><?= $detail['status'] === 'NEW' ? 'Company belum membuka proposal ini. Tanda dilihat muncul otomatis.' : 'Pakai alasan penolakan untuk memperbaiki proposal berikutnya.' ?></p>
          <a href="eo.php?tab=discover" class="btn btn-primary w-full">Cari Company</a>
        </section>
      <?php endif; ?>
      <section class="card" aria-labelledby="judulCetak">
        <h2 id="judulCetak">Dokumen</h2>
        <a href="report.php?type=proposal_receipt&amp;id=<?= (int)$detail['proposal_id'] ?>" target="_blank" rel="noopener" class="btn btn-light w-full"><?= icon('printer', 20) ?>Cetak Bukti Pengajuan</a>
      </section>
    </aside>
  </div>

<?php else: ?>

  <div class="page-head">
    <div>
      <h1>Proposal terkirim</h1>
      <p><?= array_sum($statusCounts) ?> proposal. Tanda dilihat muncul saat Company membuka PDF kamu.</p>
    </div>
    <div class="row gap-12">
      <a href="report.php?type=unresponded" target="_blank" rel="noopener" class="btn btn-light"><?= icon('printer', 20) ?>Cetak Belum Direspons</a>
      <a href="eo.php?tab=discover" class="btn btn-primary"><?= icon('search', 20) ?>Cari Company</a>
    </div>
  </div>

  <nav class="cat-pills" aria-label="Filter status">
    <a href="eo.php?tab=proposals" class="cat-pill" <?= $statusFilter === '' ? ' aria-current="page"' : '' ?>>Semua <span><?= array_sum($statusCounts) ?></span></a>
    <?php foreach ($statusLabels as $st => $lbl): ?>
      <a href="eo.php?tab=proposals&amp;status=<?= $st ?>" class="cat-pill" <?= $statusFilter === $st ? ' aria-current="page"' : '' ?>><?= $lbl ?> <span><?= $statusCounts[$st] ?></span></a>
    <?php endforeach; ?>
  </nav>

  <?php if (empty($proposals)): ?>
    <div class="card empty-state">
      <span class="empty-icon"><?= icon('send', 86) ?></span>
      <h2><?= $statusFilter === '' ? 'Belum ada proposal' : 'Tidak ada proposal ' . e(strtolower($statusLabels[$statusFilter] ?? '')) ?></h2>
      <p>Cari Company yang cocok, lalu kirim proposal PDF untuk Event kamu.</p>
      <a href="eo.php?tab=discover" class="btn btn-primary btn-empty">Cari Company</a>
    </div>
  <?php else: ?>
    <section class="card" aria-label="Daftar proposal">
      <div class="list-rows">
        <?php foreach ($proposals as $p): ?>
          <a class="list-row" href="eo.php?tab=proposals&amp;id=<?= (int)$p['proposal_id'] ?><?= $statusFilter !== '' ? '&amp;status=' . e($statusFilter) : '' ?>">
            <?= entity_avatar($p['company_name'], $p['company_logo'] ?? null) ?>
            <div class="list-row-main">
              <b><?= e($p['company_name']) ?></b>
              <span><?= e($p['event_name']) ?> · <?= format_rupiah($p['requested_amount']) ?></span>
            </div>
            <div class="list-row-end">
              <span class="small muted hide-sm"><?= $p['opened_at'] ? 'Dilihat ' . e(format_date_id($p['opened_at'])) : 'Belum dibuka' ?></span>
              <?= status_badge($p['status']) ?>
              <?= icon('chevron-right', 20, 'muted') ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>