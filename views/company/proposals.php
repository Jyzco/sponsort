<?php
// View kotak masuk proposal Company: detail PDF, riwayat status, dan form keputusan.
/** @var array $user Disiapkan oleh controller */
$uid = (int)$user['user_id'];
$statusFilter = $_GET['status'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);

// Transaksi T7: ubah status NEW menjadi IN_REVIEW otomatis saat proposal dibuka Company.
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
            eo.name AS eo_name, eo.location AS eo_location, eo.logo_ref AS eo_logo, e.eo_id,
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
$statusCounts = ['NEW' => 0, 'IN_REVIEW' => 0, 'ACCEPTED' => 0, 'REJECTED' => 0];
foreach (db_fetch_all('SELECT status, COUNT(*) AS n FROM proposal WHERE company_id = ? GROUP BY status', 'i', [$uid]) as $r) {
    $statusCounts[$r['status']] = (int)$r['n'];
}
$statusLabels = ['NEW' => 'Baru', 'IN_REVIEW' => 'Ditinjau', 'ACCEPTED' => 'Diterima', 'REJECTED' => 'Ditolak'];
?>

<?php if ($detail): $pid = (int)$detail['proposal_id']; ?>
  <a href="company.php?tab=proposals" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Proposal Masuk</a>
  <div class="page-head">
    <div>
      <h1><?= e($detail['event_name']) ?></h1>
      <p><?= e($detail['eo_name']) ?> · <?= format_rupiah($detail['requested_amount']) ?> diajukan · dikirim <?= e(format_date_id($detail['sent_at'])) ?></p>
    </div>
  </div>

  <div class="layout-aside detail-layout">
    <section class="card detail-main" aria-labelledby="judulPdf">
      <?= status_bar($detail['status']) ?>
      <div class="space-between wrap gap-12 mt-16 mb-12">
        <h2 id="judulPdf" class="mb-0">Proposal PDF</h2>
        <div class="row gap-8">
          <a href="file.php?type=proposal&amp;id=<?= $pid ?>" target="_blank" rel="noopener" class="btn btn-light btn-sm"><?= icon('external', 18) ?>Layar Penuh</a>
          <a href="file.php?type=proposal&amp;id=<?= $pid ?>&amp;download=1" class="btn btn-light btn-sm"><?= icon('download', 18) ?>Unduh</a>
        </div>
      </div>
      <div class="pdf-embed-wrap">
        <iframe src="file.php?type=proposal&amp;id=<?= $pid ?>" title="Proposal PDF <?= e($detail['event_name']) ?>"></iframe>
      </div>
      <?php if (!empty($detail['proposal_message'])): ?>
        <div class="form-section">
          <h2>Pesan dari EO</h2>
          <p class="mb-0"><?= nl2br(e($detail['proposal_message'])) ?></p>
        </div>
      <?php endif; ?>
      <div class="form-section">
        <h2>Event</h2>
        <dl class="info-list cols-2">
          <div><dt>Tanggal</dt><dd><?= e(format_date_id($detail['start_date'])) ?>–<?= e(format_date_id($detail['end_date'])) ?></dd></div>
          <div><dt>Kota</dt><dd><?= e($detail['event_location']) ?></dd></div>
          <div><dt>Mode sponsorship</dt><dd><?= $detail['sponsorship_mode'] === 'SINGLE' ? 'Satu sponsor utama' : 'Beberapa sponsor' ?></dd></div>
          <div><dt>Fokus SDG</dt><dd><?= e($detail['sdg_goal']) ?></dd></div>
        </dl>
      </div>
    </section>

    <aside class="stack detail-side" style="gap:20px">
      <?php if ($detail['status'] === 'IN_REVIEW' && is_verified_user($user)): ?>
        <section class="focus-card" aria-labelledby="judulKeputusan">
          <h2 id="judulKeputusan">Beri keputusan</h2>
          <p>Accept berarti setuju melanjutkan pembicaraan, bukan kontrak atau pembayaran. Reject menutup diskusi proposal ini.</p>
          <button type="button" class="btn btn-light w-full" data-open-dialog="dlgAccept">Accept</button>
          <button type="button" class="btn btn-reject w-full" data-open-dialog="dlgReject">Reject</button>
          <?php if (!empty($detail['conversation_id'])): ?>
            <a href="company.php?tab=messages&amp;conv=<?= (int)$detail['conversation_id'] ?>" class="btn btn-ghost-light w-full"><?= icon('message', 20) ?>Buka Diskusi</a>
          <?php endif; ?>
        </section>
      <?php elseif ($detail['status'] === 'ACCEPTED' || $detail['status'] === 'REJECTED'): ?>
        <section class="card" aria-labelledby="judulKeputusan">
          <h2 id="judulKeputusan">Keputusan kamu</h2>
          <p class="muted mb-8"><?= e(format_date_id($detail['responded_at'], true)) ?></p>
          <p class="mb-0"><b><?= e($detail['reason_label'] ?: '-') ?></b></p>
          <?php if (!empty($detail['response_note'])): ?><p class="muted mt-8">“<?= e($detail['response_note']) ?>”</p><?php endif; ?>
          <div class="stack mt-16" style="gap:8px">
            <?php if (!empty($detail['conversation_id'])): ?>
              <a href="company.php?tab=messages&amp;conv=<?= (int)$detail['conversation_id'] ?>" class="btn <?= $detail['status'] === 'ACCEPTED' ? 'btn-primary' : 'btn-light' ?> w-full"><?= icon('message', 20) ?><?= $detail['status'] === 'ACCEPTED' ? 'Buka Diskusi' : 'Lihat Diskusi' ?></a>
            <?php endif; ?>
            <?php if ($detail['status'] === 'ACCEPTED'): ?>
              <a href="report.php?type=agreement_summary&amp;id=<?= $pid ?>" target="_blank" rel="noopener" class="btn btn-light w-full"><?= icon('printer', 20) ?>Ringkasan Kesepakatan</a>
            <?php endif; ?>
          </div>
        </section>
      <?php elseif (!is_verified_user($user)): ?>
        <section class="card"><h2>Menunggu verifikasi</h2><p class="muted mb-0">Akun kamu perlu diverifikasi Admin sebelum bisa memberi keputusan.</p></section>
      <?php endif; ?>

      <section class="card" aria-labelledby="judulPengirim">
        <h2 id="judulPengirim">Pengirim</h2>
        <div class="list-row" style="padding:0;border:0">
          <?= entity_avatar($detail['eo_name'], $detail['eo_logo'] ?? null, 'md') ?>
          <div class="list-row-main"><b><?= e($detail['eo_name']) ?></b><span><?= e($detail['eo_location']) ?></span></div>
        </div>
        <a href="company.php?tab=discover&amp;eo_id=<?= (int)$detail['eo_id'] ?>" class="btn btn-light w-full mt-16">Lihat Profil EO</a>
      </section>
    </aside>
  </div>

  <?php if ($detail['status'] === 'IN_REVIEW' && is_verified_user($user)):
    $formState = $formState ?? [];
    $respOld = $formState['respond_old'] ?? null;
    $respErr = $formState['respond_errors'] ?? [];
    $respDec = (string)($respOld['decision'] ?? '');
    $accReasonVal = ($respDec === 'ACCEPTED' && $respOld !== null) ? (int)$respOld['response_reason_id'] : 0;
    $accNoteVal = ($respDec === 'ACCEPTED' && $respOld !== null) ? (string)$respOld['response_note'] : '';
    $rejReasonVal = ($respDec === 'REJECTED' && $respOld !== null) ? (int)$respOld['response_reason_id'] : 0;
    $rejNoteVal = ($respDec === 'REJECTED' && $respOld !== null) ? (string)$respOld['response_note'] : '';
  ?>
    <dialog class="modal" id="dlgAccept" aria-labelledby="dlgAcceptTitle"<?= ($respDec === 'ACCEPTED' && !empty($respErr)) ? ' data-auto-open="1"' : '' ?>>
      <form method="post" action="company.php?tab=proposals&amp;id=<?= $pid ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="respond_proposal" />
        <input type="hidden" name="proposal_id" value="<?= $pid ?>" />
        <input type="hidden" name="decision" value="ACCEPTED" />
        <div class="modal-text">
          <h2 id="dlgAcceptTitle">Terima proposal ini?</h2>
          <p><?= e($detail['eo_name']) ?> akan diberi tahu dan Diskusi tetap terbuka untuk membahas detail kerja sama.</p>
        </div>
        <div class="stack" style="gap:12px">
          <div class="field">
            <label for="accReason">Alasan (opsional)</label>
            <select id="accReason" name="response_reason_id">
              <option value="0">Pilih alasan</option>
              <?php foreach ($acceptReasons as $ar): ?><option value="<?= (int)$ar['reason_id'] ?>" <?= ((int)$ar['reason_id'] === $accReasonVal) ? 'selected' : '' ?>><?= e($ar['label']) ?></option><?php endforeach; ?>
            </select>
            <span class="field-error" role="alert"<?= ($respDec !== 'ACCEPTED' || empty($respErr['response_reason_id'])) ? ' hidden' : '' ?>><?= $respDec === 'ACCEPTED' ? e($respErr['response_reason_id'] ?? '') : '' ?></span>
          </div>
          <div class="field">
            <label for="accNote">Catatan untuk EO (opsional)</label>
            <textarea id="accNote" name="response_note" rows="3" maxlength="2000" placeholder="Contoh: Mari jadwalkan meeting minggu depan."><?= e($accNoteVal) ?></textarea>
            <span class="field-error" role="alert"<?= ($respDec !== 'ACCEPTED' || empty($respErr['response_note'])) ? ' hidden' : '' ?>><?= $respDec === 'ACCEPTED' ? e($respErr['response_note'] ?? '') : '' ?></span>
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-light" data-close-dialog>Batal</button>
          <button type="submit" class="btn btn-primary" data-loading-text="Memproses...">Accept</button>
        </div>
      </form>
    </dialog>

    <dialog class="modal" id="dlgReject" aria-labelledby="dlgRejectTitle"<?= ($respDec === 'REJECTED' && !empty($respErr)) ? ' data-auto-open="1"' : '' ?>>
      <form method="post" action="company.php?tab=proposals&amp;id=<?= $pid ?>" onsubmit="return validateRejectForm(this)" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="respond_proposal" />
        <input type="hidden" name="proposal_id" value="<?= $pid ?>" />
        <input type="hidden" name="decision" value="REJECTED" />
        <div class="modal-text">
          <h2 id="dlgRejectTitle">Tolak proposal ini?</h2>
          <p>Diskusi proposal akan ditutup. Alasan kamu dikirim ke <?= e($detail['eo_name']) ?> supaya bisa memperbaiki proposal berikutnya.</p>
        </div>
        <div class="stack" style="gap:12px">
          <div class="field">
            <label for="rejReason">Alasan penolakan</label>
            <select id="rejReason" name="response_reason_id" required onchange="toggleRejectNoteReq(this)"<?= ($respDec === 'REJECTED' && !empty($respErr['response_reason_id'])) ? ' aria-invalid="true"' : '' ?>>
              <option value="">Pilih alasan</option>
              <?php foreach ($rejectReasons as $rr): ?><option value="<?= (int)$rr['reason_id'] ?>" data-requires-note="<?= (int)$rr['requires_note'] ?>" <?= ((int)$rr['reason_id'] === $rejReasonVal) ? 'selected' : '' ?>><?= e($rr['label']) ?></option><?php endforeach; ?>
            </select>
            <span class="field-error" role="alert"<?= ($respDec !== 'REJECTED' || empty($respErr['response_reason_id'])) ? ' hidden' : '' ?>><?= $respDec === 'REJECTED' ? e($respErr['response_reason_id'] ?? '') : '' ?></span>
          </div>
          <div class="field">
            <label for="rejNote">Catatan <span class="reject-note-req muted">(opsional)</span></label>
            <textarea id="rejNote" name="response_note" rows="3" maxlength="2000" placeholder="Masukan singkat untuk EO"<?= ($respDec === 'REJECTED' && !empty($respErr['response_note'])) ? ' aria-invalid="true"' : '' ?>><?= e($rejNoteVal) ?></textarea>
            <span class="field-error" data-reject-note-error role="alert"<?= ($respDec !== 'REJECTED' || empty($respErr['response_note'])) ? ' hidden' : '' ?>><?= $respDec === 'REJECTED' ? e($respErr['response_note'] ?? '') : '' ?></span>
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-light" data-close-dialog>Batal</button>
          <button type="submit" class="btn btn-danger" data-loading-text="Memproses...">Reject</button>
        </div>
      </form>
    </dialog>
  <?php endif; ?>

<?php else: ?>

<div class="page-head">
  <div>
    <h1>Proposal masuk</h1>
    <p>Membuka proposal Baru mengubah statusnya menjadi Ditinjau dan membuka Diskusi.</p>
  </div>
  <a href="report.php?type=unresponded" target="_blank" rel="noopener" class="btn btn-light"><?= icon('printer', 20) ?>Cetak Belum Direspons</a>
</div>

<nav class="cat-pills" aria-label="Filter status">
  <a href="company.php?tab=proposals" class="cat-pill"<?= $statusFilter === '' ? ' aria-current="page"' : '' ?>>Semua <span><?= array_sum($statusCounts) ?></span></a>
  <?php foreach ($statusLabels as $st => $lbl): ?>
    <a href="company.php?tab=proposals&amp;status=<?= $st ?>" class="cat-pill"<?= $statusFilter === $st ? ' aria-current="page"' : '' ?>><?= $lbl ?> <span><?= $statusCounts[$st] ?></span></a>
  <?php endforeach; ?>
</nav>

<?php if (empty($proposals)): ?>
  <div class="card empty-state">
    <span class="empty-icon"><?= icon('inbox', 86) ?></span>
    <h2><?= $statusFilter === '' ? 'Belum ada proposal masuk' : 'Tidak ada proposal ' . e(strtolower($statusLabels[$statusFilter] ?? '')) ?></h2>
    <p>Proposal dari Event Organizer akan muncul di sini. Lengkapi profil supaya lebih mudah ditemukan.</p>
    <a href="company.php?tab=profile" class="btn btn-primary btn-empty">Edit Profil</a>
  </div>
<?php else: ?>
  <section class="card" aria-label="Daftar proposal">
    <div class="list-rows">
      <?php foreach ($proposals as $p): ?>
        <a class="list-row<?= $p['status'] === 'NEW' ? ' is-new-row' : '' ?>" href="company.php?tab=proposals&amp;id=<?= (int)$p['proposal_id'] ?>">
          <?= entity_avatar($p['eo_name'], $p['eo_logo'] ?? null) ?>
          <div class="list-row-main">
            <b><?= e($p['event_name']) ?></b>
            <span><?= e($p['eo_name']) ?> · <?= format_rupiah($p['requested_amount']) ?></span>
          </div>
          <div class="list-row-end">
            <span class="small muted hide-sm"><?= e(format_date_id($p['sent_at'])) ?></span>
            <?= status_badge($p['status']) ?>
            <?= icon('chevron-right', 20, 'muted') ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
<?php endif; ?>
