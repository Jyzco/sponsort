<?php

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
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
<?php
$unreadTotal = count(array_filter($notifications, fn($n) => (int)$n['is_read'] === 0));
$byDay = [];
foreach ($notifications as $n) {
  $byDay[substr((string)$n['created_at'], 0, 10)][] = $n;
}
$typeIcon = fn(string $t): string => match (true) {
  str_contains($t, 'PARTNER') => 'award',
  str_contains($t, 'INTEREST') => 'message',
  str_contains($t, 'RESPONDED') => 'check',
  str_contains($t, 'REJECT') => 'x',
  str_contains($t, 'MESSAGE') => 'message',
  str_contains($t, 'VERIF') => 'shield-check',
  default => 'send',
};
$todayStr = date('Y-m-d');
$yesterdayStr = date('Y-m-d', strtotime('-1 day'));
?>

<div class="page-head">
  <div>
    <h1>Notifikasi</h1>
    <p><?= $unreadTotal > 0 ? $unreadTotal . ' belum dibaca.' : 'Semua sudah dibaca.' ?></p>
  </div>
  <?php if ($unreadTotal > 0): ?>
    <form method="post" action="<?= e($baseUrl) ?>?tab=notifications">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all_read" />
      <button type="submit" class="btn btn-light"><?= icon('check', 20) ?>Tandai Semua Dibaca</button>
    </form>
  <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
  <div class="card empty-state">
    <span class="empty-icon"><?= icon('bell', 86) ?></span>
    <h2>Belum ada notifikasi</h2>
    <p>Notifikasi muncul saat ada proposal, respons, minat, atau permintaan Partner Kami.</p>
  </div>
<?php else: ?>
  <div class="stack" style="gap:24px">
    <?php foreach ($byDay as $day => $items): ?>
      <section class="notif-day" aria-labelledby="hari<?= e($day) ?>">
        <h2 id="hari<?= e($day) ?>" class="notif-date"><?= $day === $todayStr ? 'Hari ini' : ($day === $yesterdayStr ? 'Kemarin' : e(format_date_id($day))) ?></h2>
        <div class="card list-rows" style="padding:8px 20px">
          <?php foreach ($items as $n):
            $targetUrl = !empty($n['proposal_id'])
              ? ($n['type'] === 'PARTNER_APPROVAL_REQUEST' ? 'eo.php?tab=partner_approvals' : $baseUrl . '?tab=proposals&id=' . (int)$n['proposal_id'])
              : ($baseUrl . '?tab=messages&conv=' . (int)$n['conversation_id']);
            $unread = (int)$n['is_read'] === 0;
          ?>
            <a class="list-row notif-row<?= $unread ? ' is-unread' : '' ?>" href="<?= e($targetUrl) ?>">
              <span class="thumb thumb-sm" style="border-radius:50%;width:44px;height:44px"><?= icon($typeIcon((string)$n['type']), 20) ?></span>
              <div class="list-row-main">
                <b><?= e($n['message_text']) ?></b>
                <span><?= e(time_ago_id($n['created_at'])) ?></span>
              </div>
              <?php if ($unread): ?><span class="unread-dot" aria-label="Belum dibaca"></span><?php endif; ?>
              <?= icon('chevron-right', 20, 'muted') ?>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>