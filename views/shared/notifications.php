<?php
/**
 * Shared Notification Center View (EO & Company)
 */
$uid = (int)$user['user_id'];
$baseUrl = role_workspace_url($user['role']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
    require_csrf();
    db_exec('UPDATE notification SET is_read = 1 WHERE recipient_id = ? AND is_read = 0', 'i', [$uid]);
    redirect_with_flash($baseUrl . '?tab=notifications', 'success', 'Semua notifikasi ditandai sudah dibaca.');
}

$notifications = db_fetch_all(
    'SELECT * FROM notification WHERE recipient_id = ? ORDER BY created_at DESC LIMIT 60',
    'i',
    [$uid]
);
?>

<div class="page-head">
  <div>
    <h1>Pusat Notifikasi</h1>
    <p class="muted small mb-0">Pembaruan real-time atas Interest, Proposal PDF, respons Company, dan permintaan izin Partner Kami.</p>
  </div>
  <?php if (!empty($notifications)): ?>
    <form method="post" action="<?= e($baseUrl) ?>?tab=notifications">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all_read" />
      <button type="submit" class="btn btn-outline btn-sm">Tandai Semua Sudah Dibaca</button>
    </form>
  <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Notifikasi</h3>
    <p class="muted small mb-0">Notifikasi muncul saat ada aktivitas Interest, pengajuan proposal, atau respons partner.</p>
  </div>
<?php else: ?>
  <div class="stack">
    <?php foreach ($notifications as $n):
      $targetUrl = !empty($n['proposal_id'])
          ? ($n['type'] === 'PARTNER_APPROVAL_REQUEST' ? 'eo.php?tab=partner_approvals' : $baseUrl . '?tab=proposals&id=' . (int)$n['proposal_id'])
          : ($baseUrl . '?tab=messages&conv=' . (int)$n['conversation_id']);
    ?>
      <div class="card card-compact notif-row <?= (int)$n['is_read'] === 0 ? 'notif-unread' : '' ?>">
        <div class="space-between gap-12 wrap">
          <div>
            <div class="row gap-8 align-center">
              <span class="pill <?= (int)$n['is_read'] === 0 ? 'pill-new' : 'pill-muted' ?> pill-xs"><?= e($n['type']) ?></span>
              <span class="small muted"><?= time_ago_id($n['created_at']) ?></span>
            </div>
            <p class="mt-8 mb-0"><?= e($n['message_text']) ?></p>
          </div>
          <a href="<?= e($targetUrl) ?>" class="btn btn-outline btn-sm">Buka Terkait &rarr;</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
