<?php
/**
 * EO Partner Kami Logo Display Approval View (Blueprint §17, BR-15)
 */
$uid = (int)$user['user_id'];

$approvals = db_fetch_all(
    'SELECT a.*, p.event_id, p.company_id, p.responded_at,
            e.name AS event_name, cmp.name AS company_name, cmp.location AS company_location
     FROM partner_display_approval a
     JOIN proposal p ON p.proposal_id = a.proposal_id
     JOIN event e ON e.event_id = p.event_id
     JOIN company cmp ON cmp.user_id = p.company_id
     WHERE e.eo_id = ?
     ORDER BY FIELD(a.status, "PENDING", "APPROVED", "DECLINED"), a.requested_at DESC',
    'i',
    [$uid]
);
?>

<div class="page-head">
  <div>
    <h1>Izin Logo Partner Kami</h1>
    <p class="muted small mb-0">
      Setelah Company menyetujui proposal (ACCEPTED), SponSort meminta izin Anda sebelum menampilkan logo EO di section <strong>Partner Kami</strong> pada profil Company (BR-15).
    </p>
  </div>
</div>

<?php if (empty($approvals)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Permintaan Partner Kami</h3>
    <p class="muted small mb-0">Permintaan persetujuan otomatis muncul saat proposal Anda berstatus ACCEPTED oleh Company.</p>
  </div>
<?php else: ?>
  <div class="stack">
    <?php foreach ($approvals as $ap): ?>
      <div class="card">
        <div class="space-between wrap gap-12">
          <div>
            <span class="pill <?= $ap['status'] === 'APPROVED' ? 'pill-accepted' : ($ap['status'] === 'PENDING' ? 'pill-review' : 'pill-rejected') ?> pill-xs">
              <?= e($ap['status']) ?>
            </span>
            <h3 class="mt-8 mb-0"><?= e($ap['company_name']) ?> &mdash; <?= e($ap['event_name']) ?></h3>
            <div class="small muted mt-4">
              Diminta pada <?= format_date_id($ap['requested_at'], true) ?>
              <?= $ap['decided_at'] ? ' &middot; Diputuskan ' . format_date_id($ap['decided_at'], true) : '' ?>
            </div>
          </div>

          <?php if ($ap['status'] === 'PENDING'): ?>
            <div class="row gap-8">
              <form method="post" action="eo.php?tab=partner_approvals">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="decide_partner_logo" />
                <input type="hidden" name="proposal_id" value="<?= (int)$ap['proposal_id'] ?>" />
                <input type="hidden" name="decision" value="APPROVED" />
                <button type="submit" class="btn btn-primary btn-sm">Setujui Tampil (Approve)</button>
              </form>
              <form method="post" action="eo.php?tab=partner_approvals">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="decide_partner_logo" />
                <input type="hidden" name="proposal_id" value="<?= (int)$ap['proposal_id'] ?>" />
                <input type="hidden" name="decision" value="DECLINED" />
                <button type="submit" class="btn btn-danger-outline btn-sm">Tolak (Decline)</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
