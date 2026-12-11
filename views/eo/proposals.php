<?php
/**
 * EO Sent Proposals Tracking View (with Status, Opened Indicator, PDF Preview & Report Print)
 */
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
    'SELECT p.*, e.name AS event_name, e.location AS event_location,
            cmp.name AS company_name, cmp.location AS company_location,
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
?>

<div class="page-head">
  <div>
    <h1>Proposal Terkirim</h1>
    <p class="muted small mb-0">Pantau status proposal secara transparan: <code>NEW &rarr; IN_REVIEW &rarr; ACCEPTED / REJECTED</code>.</p>
  </div>
  <div class="row gap-8 wrap">
    <a href="report.php?type=unresponded" target="_blank" class="btn btn-outline btn-sm">Cetak Proposal Belum Direspons</a>
    <a href="eo.php?tab=discover" class="btn btn-primary btn-sm">+ Ajukan Proposal Baru</a>
  </div>
</div>

<div class="row gap-8 wrap mb-16">
  <a href="eo.php?tab=proposals" class="chip-tab <?= $statusFilter === '' ? 'active' : '' ?>">Semua</a>
  <a href="eo.php?tab=proposals&status=NEW" class="chip-tab <?= $statusFilter === 'NEW' ? 'active' : '' ?>">NEW</a>
  <a href="eo.php?tab=proposals&status=IN_REVIEW" class="chip-tab <?= $statusFilter === 'IN_REVIEW' ? 'active' : '' ?>">IN_REVIEW</a>
  <a href="eo.php?tab=proposals&status=ACCEPTED" class="chip-tab <?= $statusFilter === 'ACCEPTED' ? 'active' : '' ?>">ACCEPTED</a>
  <a href="eo.php?tab=proposals&status=REJECTED" class="chip-tab <?= $statusFilter === 'REJECTED' ? 'active' : '' ?>">REJECTED</a>
</div>

<?php if ($detail): $b = proposal_status_badge($detail['status']); ?>
  <div class="card mb-24">
    <div class="space-between wrap gap-12">
      <div>
        <span class="pill <?= e($b['class']) ?>"><?= e($b['label']) ?></span>
        <h2 class="mt-8 mb-0"><?= e($detail['event_name']) ?> &rarr; <?= e($detail['company_name']) ?></h2>
        <div class="small muted mt-4">
          Dikirim: <?= format_date_id($detail['sent_at'], true) ?>
          &middot; Nominal: <strong><?= format_rupiah($detail['requested_amount']) ?></strong>
          &middot; <?= $detail['opened_at'] ? 'Dibuka Company: ' . format_date_id($detail['opened_at'], true) : 'Belum dibuka oleh Company' ?>
        </div>
      </div>
      <div class="row gap-8 wrap">
        <a href="file.php?type=proposal&id=<?= (int)$detail['proposal_id'] ?>" target="_blank" class="btn btn-outline btn-sm">Buka PDF</a>
        <a href="file.php?type=proposal&id=<?= (int)$detail['proposal_id'] ?>&download=1" class="btn btn-outline btn-sm">Unduh PDF</a>
        <a href="report.php?type=proposal_receipt&id=<?= (int)$detail['proposal_id'] ?>" target="_blank" class="btn btn-outline btn-sm">Cetak Bukti Pengajuan</a>
        <?php if ($detail['status'] === 'ACCEPTED'): ?>
          <a href="report.php?type=agreement_summary&id=<?= (int)$detail['proposal_id'] ?>" target="_blank" class="btn btn-primary btn-sm">Ringkasan Kesepakatan</a>
        <?php endif; ?>
        <?php if (!empty($detail['conversation_id'])): ?>
          <a href="eo.php?tab=messages&conv=<?= (int)$detail['conversation_id'] ?>" class="btn btn-primary btn-sm">Buka Discussion Room</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($detail['proposal_message'])): ?>
      <div class="card card-soft mt-14">
        <strong class="small">Pesan Pengantar Anda:</strong>
        <p class="small mb-0 mt-4"><?= nl2br(e($detail['proposal_message'])) ?></p>
      </div>
    <?php endif; ?>

    <?php if ($detail['status'] === 'ACCEPTED' || $detail['status'] === 'REJECTED'): ?>
      <div class="alert-banner <?= $detail['status'] === 'ACCEPTED' ? 'alert-success' : 'alert-danger' ?> mt-14 mb-0">
        <div>
          <strong>Keputusan Company (<?= format_date_id($detail['responded_at'], true) ?>):</strong>
          <?= e($detail['reason_label'] ?: '-') ?>
          <?php if (!empty($detail['response_note'])): ?>
            <div class="small mt-4">Catatan: <?= e($detail['response_note']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (empty($proposals)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Proposal</h3>
    <p class="muted small mb-0">Ajukan proposal sponsorship PDF melalui menu <strong>Cari Company</strong>.</p>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Event</th>
            <th>Company</th>
            <th>Dokumen PDF</th>
            <th>Nominal</th>
            <th>Status &amp; Riwayat</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($proposals as $p): $b = proposal_status_badge($p['status']); ?>
            <tr>
              <td><strong><?= e($p['event_name']) ?></strong></td>
              <td><?= e($p['company_name']) ?><div class="small muted"><?= e($p['company_location']) ?></div></td>
              <td><a href="file.php?type=proposal&id=<?= (int)$p['proposal_id'] ?>" target="_blank" class="small text-primary"><?= e($p['document_name']) ?></a></td>
              <td class="mono"><?= format_rupiah($p['requested_amount']) ?></td>
              <td>
                <span class="pill <?= e($b['class']) ?> pill-xs"><?= e($b['label']) ?></span>
                <div class="small muted mt-4">
                  <?= $p['opened_at'] ? 'Dilihat: ' . format_date_id($p['opened_at']) : 'Belum dilihat' ?>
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
  </div>
<?php endif; ?>
