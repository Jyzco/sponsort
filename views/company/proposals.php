<?php
/**
 * Company Incoming Proposals View
 * Implements T7: Opening a NEW proposal automatically transitions NEW -> IN_REVIEW and opens PROPOSAL conversation!
 * Implements T8: Accept (optional reason, keeps chat OPEN, triggers Partner Kami request) or Reject (mandatory reason, closes chat).
 */
$uid = (int)$user['user_id'];
$statusFilter = $_GET['status'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);

// Transaction T7: Automatic NEW -> IN_REVIEW on open
if ($selectedId > 0 && is_verified_user($user)) {
    $checkProp = db_fetch_one(
        'SELECT proposal_id, event_id, company_id, status FROM proposal WHERE proposal_id = ? AND company_id = ? LIMIT 1',
        'ii',
        [$selectedId, $uid]
    );
    if ($checkProp && $checkProp['status'] === 'NEW') {
        db_transaction(function () use ($checkProp) {
            $pid = (int)$checkProp['proposal_id'];
            db_exec(
                'UPDATE proposal SET status = "IN_REVIEW", opened_at = NOW() WHERE proposal_id = ? AND status = "NEW"',
                'i',
                [$pid]
            );
            $hasConv = db_fetch_one('SELECT conversation_id FROM conversation WHERE proposal_id = ?', 'i', [$pid]);
            if (!$hasConv) {
                db_insert(
                    'INSERT INTO conversation (event_id, company_id, source, proposal_id, state, created_at)
                     VALUES (?, ?, "PROPOSAL", ?, "OPEN", NOW())',
                    'iii',
                    [(int)$checkProp['event_id'], (int)$checkProp['company_id'], $pid]
                );
            }
        });
    }
}

$where = ['p.company_id = ?'];
$types = 'i';
$params = [$uid];
if (in_array($statusFilter, ['NEW', 'IN_REVIEW', 'ACCEPTED', 'REJECTED'], true)) {
    $where[] = 'p.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

$proposals = db_fetch_all(
    'SELECT p.*, e.name AS event_name, e.location AS event_location, e.start_date, e.end_date, e.sponsorship_mode, e.sdg_goal,
            eo.name AS eo_name, eo.location AS eo_location,
            rr.label AS reason_label,
            c.conversation_id, c.state AS conv_state
     FROM proposal p
     JOIN event e ON e.event_id = p.event_id
     JOIN event_organizer eo ON eo.user_id = e.eo_id
     LEFT JOIN response_reason rr ON rr.reason_id = p.response_reason_id
     LEFT JOIN conversation c ON c.proposal_id = p.proposal_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY FIELD(p.status, "NEW", "IN_REVIEW", "ACCEPTED", "REJECTED"), p.sent_at DESC',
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

$acceptReasons = db_fetch_all('SELECT * FROM response_reason WHERE reason_type = "ACCEPT" AND is_active = 1 ORDER BY reason_id');
$rejectReasons = db_fetch_all('SELECT * FROM response_reason WHERE reason_type = "REJECT" AND is_active = 1 ORDER BY reason_id');
?>

<div class="page-head">
  <div>
    <h1>Proposal Masuk</h1>
    <p class="muted small mb-0">Membuka proposal berstatus <code>NEW</code> otomatis mengubah status menjadi <code>IN_REVIEW</code> dan membuka Discussion Room.</p>
  </div>
  <a href="report.php?type=unresponded" target="_blank" class="btn btn-outline btn-sm">Cetak Proposal Belum Direspons</a>
</div>

<div class="row gap-8 wrap mb-16">
  <a href="company.php?tab=proposals" class="chip-tab <?= $statusFilter === '' ? 'active' : '' ?>">Semua</a>
  <a href="company.php?tab=proposals&status=NEW" class="chip-tab <?= $statusFilter === 'NEW' ? 'active' : '' ?>">NEW</a>
  <a href="company.php?tab=proposals&status=IN_REVIEW" class="chip-tab <?= $statusFilter === 'IN_REVIEW' ? 'active' : '' ?>">IN_REVIEW</a>
  <a href="company.php?tab=proposals&status=ACCEPTED" class="chip-tab <?= $statusFilter === 'ACCEPTED' ? 'active' : '' ?>">ACCEPTED</a>
  <a href="company.php?tab=proposals&status=REJECTED" class="chip-tab <?= $statusFilter === 'REJECTED' ? 'active' : '' ?>">REJECTED</a>
</div>

<?php if ($detail): $b = proposal_status_badge($detail['status']); ?>
  <div class="card mb-24">
    <div class="space-between wrap gap-12 mb-12">
      <div>
        <div class="row gap-8 wrap">
          <span class="pill <?= e($b['class']) ?>"><?= e($b['label']) ?></span>
          <span class="pill pill-info pill-xs"><?= e($detail['sponsorship_mode']) ?></span>
          <span class="pill pill-sdg pill-xs"><?= e($detail['sdg_goal']) ?></span>
        </div>
        <h2 class="mt-8 mb-0"><?= e($detail['event_name']) ?></h2>
        <div class="small muted mt-4">
          Oleh <strong><?= e($detail['eo_name']) ?></strong> (<?= e($detail['eo_location']) ?>)
          &middot; Lokasi Event: <?= e($detail['event_location']) ?>
          &middot; Diajukan: <strong><?= format_rupiah($detail['requested_amount']) ?></strong>
        </div>
        <div class="small muted mt-4">
          Dikirim: <?= format_date_id($detail['sent_at'], true) ?>
          <?= $detail['opened_at'] ? ' &middot; Dibuka: ' . format_date_id($detail['opened_at'], true) : '' ?>
        </div>
      </div>

      <div class="row gap-8 wrap">
        <a href="file.php?type=proposal&id=<?= (int)$detail['proposal_id'] ?>" target="_blank" class="btn btn-outline btn-sm">Lihat PDF Fullscreen</a>
        <a href="file.php?type=proposal&id=<?= (int)$detail['proposal_id'] ?>&download=1" class="btn btn-outline btn-sm">Unduh PDF</a>
        <?php if ($detail['status'] === 'ACCEPTED'): ?>
          <a href="report.php?type=agreement_summary&id=<?= (int)$detail['proposal_id'] ?>" target="_blank" class="btn btn-primary btn-sm">Cetak Ringkasan Kesepakatan</a>
        <?php endif; ?>
        <?php if (!empty($detail['conversation_id'])): ?>
          <a href="company.php?tab=messages&conv=<?= (int)$detail['conversation_id'] ?>" class="btn btn-primary btn-sm">Buka Discussion Room</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($detail['proposal_message'])): ?>
      <div class="card card-soft mb-12">
        <strong class="small">Pesan dari EO:</strong>
        <p class="small mb-0 mt-4"><?= nl2br(e($detail['proposal_message'])) ?></p>
      </div>
    <?php endif; ?>

    <div class="pdf-embed-wrap mb-16">
      <iframe src="file.php?type=proposal&id=<?= (int)$detail['proposal_id'] ?>" title="Dokumen Proposal PDF"></iframe>
    </div>

    <?php if ($detail['status'] === 'IN_REVIEW' && is_verified_user($user)): ?>
      <div class="alert-banner alert-info mb-16">
        <strong>Catatan Scope SponSort (§16 &amp; BR-14):</strong> Keputusan <strong>Accept</strong> menandakan kesediaan melanjutkan diskusi bisnis (bukan kontrak legal atau transaksi pembayaran).
      </div>

      <div class="split-2">
        <div class="card card-soft">
          <h3 style="color:#06695f">Setujui Proposal (ACCEPT)</h3>
          <form method="post" action="company.php?tab=proposals" class="stack mt-8">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="respond_proposal" />
            <input type="hidden" name="proposal_id" value="<?= (int)$detail['proposal_id'] ?>" />
            <input type="hidden" name="decision" value="ACCEPTED" />
            <div class="field">
              <label>Alasan Penerimaan (Opsional)</label>
              <select name="response_reason_id">
                <option value="0">-- Pilih alasan (opsional) --</option>
                <?php foreach ($acceptReasons as $ar): ?>
                  <option value="<?= (int)$ar['reason_id'] ?>"><?= e($ar['label']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label>Catatan untuk EO (Opsional)</label>
              <textarea name="response_note" rows="2" placeholder="Contoh: Mari jadwalkan meeting lanjutan di Discussion Room..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary w-full">Accept &amp; Lanjutkan Discussion Room</button>
          </form>
        </div>

        <div class="card card-soft">
          <h3 style="color:#b91c1c">Tolak Proposal (REJECT)</h3>
          <form method="post" action="company.php?tab=proposals" class="stack mt-8" onsubmit="return validateRejectForm(this)">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="respond_proposal" />
            <input type="hidden" name="proposal_id" value="<?= (int)$detail['proposal_id'] ?>" />
            <input type="hidden" name="decision" value="REJECTED" />
            <div class="field">
              <label>Alasan Penolakan (Wajib - FR-18) *</label>
              <select name="response_reason_id" required onchange="toggleRejectNoteReq(this)">
                <option value="">-- Pilih alasan penolakan --</option>
                <?php foreach ($rejectReasons as $rr): ?>
                  <option value="<?= (int)$rr['reason_id'] ?>" data-requires-note="<?= (int)$rr['requires_note'] ?>"><?= e($rr['label']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label>Catatan Tambahan <span class="reject-note-req muted">(opsional, wajib jika pilih Other)</span></label>
              <textarea name="response_note" rows="2" placeholder="Berikan umpan balik singkat agar EO dapat mengevaluasi..."></textarea>
            </div>
            <button type="submit" class="btn btn-danger-outline w-full">Reject &amp; Tutup Chat Proposal</button>
          </form>
        </div>
      </div>
    <?php elseif ($detail['status'] === 'ACCEPTED' || $detail['status'] === 'REJECTED'): ?>
      <div class="alert-banner <?= $detail['status'] === 'ACCEPTED' ? 'alert-success' : 'alert-danger' ?> mb-0">
        <div>
          <strong>Keputusan Anda (<?= format_date_id($detail['responded_at'], true) ?>):</strong>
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
    <h3>Belum Ada Proposal Masuk</h3>
    <p class="muted small mb-0">Proposal yang diajukan oleh Event Organizer akan tampil di sini.</p>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Event</th>
            <th>Event Organizer</th>
            <th>Nominal</th>
            <th>Status</th>
            <th>Tanggal Masuk</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($proposals as $p): $b = proposal_status_badge($p['status']); ?>
            <tr>
              <td><strong><?= e($p['event_name']) ?></strong><div class="small muted"><?= e($p['event_location']) ?></div></td>
              <td><?= e($p['eo_name']) ?></td>
              <td class="mono"><?= format_rupiah($p['requested_amount']) ?></td>
              <td><span class="pill <?= e($b['class']) ?> pill-xs"><?= e($b['label']) ?></span></td>
              <td class="small muted"><?= format_date_id($p['sent_at']) ?></td>
              <td class="text-right">
                <a href="company.php?tab=proposals&id=<?= (int)$p['proposal_id'] ?>" class="btn btn-primary btn-sm">
                  <?= $p['status'] === 'NEW' ? 'Buka (Set In Review)' : 'Detail' ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
