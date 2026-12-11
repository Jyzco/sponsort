<?php
/**
 * Navigasi ruang kerja: header dengan menu pil (desktop), menu akun, dan bottom bar (mobile).
 * Butuh $user (dari current_user()) dan $tab (tab aktif).
 */
$role = $user['role'];
$uid = (int)$user['user_id'];
$unreadCountRow = db_fetch_one(
    'SELECT COUNT(*) AS cnt FROM notification WHERE recipient_id = ? AND is_read = 0',
    'i',
    [$uid]
);
$unreadNotifs = (int)($unreadCountRow['cnt'] ?? 0);

$pendingPartnerCount = 0;
if ($role === 'EO') {
    $ppRow = db_fetch_one(
        'SELECT COUNT(*) AS cnt FROM partner_display_approval a
         JOIN proposal p ON p.proposal_id = a.proposal_id
         JOIN event e ON e.event_id = p.event_id
         WHERE e.eo_id = ? AND a.status = "PENDING"',
        'i',
        [$uid]
    );
    $pendingPartnerCount = (int)($ppRow['cnt'] ?? 0);
}

$pendingVerifCount = 0;
if ($role === 'ADMIN') {
    $pvRow = db_fetch_one('SELECT COUNT(*) AS cnt FROM user_account WHERE verification_status = "PENDING"');
    $pendingVerifCount = (int)($pvRow['cnt'] ?? 0);
}

// Menu utama. 'bottom' => tampil di bottom bar mobile.
$navItems = match ($role) {
    'EO' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'url' => 'eo.php?tab=dashboard', 'bottom' => true],
        ['id' => 'events', 'label' => 'Event Saya', 'icon' => 'calendar', 'url' => 'eo.php?tab=events'],
        ['id' => 'discover', 'label' => 'Cari Company', 'icon' => 'search', 'url' => 'eo.php?tab=discover', 'bottom' => true],
        ['id' => 'proposals', 'label' => 'Proposal', 'icon' => 'send', 'url' => 'eo.php?tab=proposals', 'bottom' => true],
        ['id' => 'messages', 'label' => 'Diskusi', 'icon' => 'message', 'url' => 'eo.php?tab=messages', 'bottom' => true],
        ['id' => 'saved', 'label' => 'Tersimpan', 'icon' => 'bookmark', 'url' => 'eo.php?tab=saved'],
    ],
    'COMPANY' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'url' => 'company.php?tab=dashboard', 'bottom' => true],
        ['id' => 'discover', 'label' => 'Cari Event', 'icon' => 'search', 'url' => 'company.php?tab=discover', 'bottom' => true],
        ['id' => 'proposals', 'label' => 'Proposal Masuk', 'icon' => 'inbox', 'url' => 'company.php?tab=proposals', 'bottom' => true],
        ['id' => 'messages', 'label' => 'Diskusi', 'icon' => 'message', 'url' => 'company.php?tab=messages', 'bottom' => true],
        ['id' => 'saved', 'label' => 'Tersimpan', 'icon' => 'bookmark', 'url' => 'company.php?tab=saved'],
    ],
    default => [
        ['id' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'dashboard', 'url' => 'admin.php?tab=dashboard', 'bottom' => true],
        ['id' => 'verifications', 'label' => 'Verifikasi Akun', 'icon' => 'shield-check', 'url' => 'admin.php?tab=verifications', 'badge' => $pendingVerifCount, 'bottom' => true],
        ['id' => 'master_data', 'label' => 'Master Data', 'icon' => 'sliders', 'url' => 'admin.php?tab=master_data', 'bottom' => true],
        ['id' => 'data_management', 'label' => 'Data Management', 'icon' => 'database', 'url' => 'admin.php?tab=data_management', 'bottom' => true],
    ],
};

// Menu akun (juga berfungsi sebagai "Lainnya" di mobile)
$base = $role === 'ADMIN' ? 'admin.php' : role_workspace_url($role);
$accountItems = [];
if ($role === 'EO') {
    $accountItems[] = ['label' => 'Event Saya', 'icon' => 'calendar', 'url' => 'eo.php?tab=events', 'mobile' => true];
    $accountItems[] = ['label' => 'Tersimpan', 'icon' => 'bookmark', 'url' => 'eo.php?tab=saved', 'mobile' => true];
    $accountItems[] = ['label' => 'Partner Kami' . ($pendingPartnerCount > 0 ? ' (' . $pendingPartnerCount . ')' : ''), 'icon' => 'award', 'url' => 'eo.php?tab=partner_approvals'];
}
if ($role === 'COMPANY') {
    $accountItems[] = ['label' => 'Tersimpan', 'icon' => 'bookmark', 'url' => 'company.php?tab=saved', 'mobile' => true];
}
if ($role !== 'ADMIN') {
    $accountItems[] = ['label' => 'Edit Profil', 'icon' => 'user', 'url' => $base . '?tab=profile'];
    $accountItems[] = ['label' => 'Notifikasi' . ($unreadNotifs > 0 ? ' (' . $unreadNotifs . ')' : ''), 'icon' => 'bell', 'url' => $base . '?tab=notifications', 'mobile' => true];
}
$accountItems[] = ['label' => 'Dampak SDG', 'icon' => 'leaf', 'url' => 'sdg.php'];
$accountItems[] = ['label' => 'Halaman Utama', 'icon' => 'home', 'url' => 'index.php'];
$accountItems[] = ['label' => 'Ganti Akun', 'icon' => 'repeat', 'url' => 'login.php'];

$roleLabel = match ($role) {
    'EO' => 'Event Organizer',
    'COMPANY' => 'Company',
    'ADMIN' => 'Admin',
    default => $role,
};
$accountEmail = $user['email'] ?? '';
?>
<div class="app-shell">
  <header class="topnav">
    <div class="topnav-inner">
      <?= brand_logo($base . ($role === 'ADMIN' ? '?tab=dashboard' : '?tab=dashboard')) ?>

      <nav class="nav-pills" aria-label="Menu utama">
        <?php foreach ($navItems as $item): ?>
          <a href="<?= e($item['url']) ?>" class="nav-pill"<?= ($tab === $item['id']) ? ' aria-current="page"' : '' ?>>
            <?= icon($item['icon'], 18) ?>
            <span><?= e($item['label']) ?></span>
            <?php if (!empty($item['badge'])): ?><span class="nav-badge"><?= (int)$item['badge'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="topnav-actions">
        <?php if ($role !== 'ADMIN'): ?>
          <a href="<?= e($base) ?>?tab=notifications" class="icon-link" aria-label="Notifikasi<?= $unreadNotifs > 0 ? ', ' . $unreadNotifs . ' belum dibaca' : '' ?>"<?= $tab === 'notifications' ? ' aria-current="page"' : '' ?>>
            <?= icon('bell', 20) ?>
            <?php if ($unreadNotifs > 0): ?><span class="count-dot" aria-hidden="true"><?= $unreadNotifs > 99 ? '99+' : $unreadNotifs ?></span><?php endif; ?>
          </a>
        <?php endif; ?>

        <details class="account">
          <summary aria-label="Menu akun <?= e($user['name']) ?>">
            <?= entity_avatar($user['name'], $user['profile']['logo_ref'] ?? null, '', (string)($user['avatar_color'] ?? '')) ?>
            <span class="account-name truncate"><?= e($user['name']) ?></span>
            <?= icon('chevron-down', 18, 'muted') ?>
          </summary>
          <div class="account-menu">
            <div class="account-head">
              <b><?= e($user['name']) ?></b>
              <span><?= e($roleLabel) ?><?= $accountEmail !== '' ? ' · ' . e($accountEmail) : '' ?></span>
            </div>
            <?php foreach ($accountItems as $ai): ?>
              <a href="<?= e($ai['url']) ?>"<?= !empty($ai['mobile']) ? ' class="mobile-only"' : '' ?>><?= icon($ai['icon'], 20) ?><span><?= e($ai['label']) ?></span></a>
            <?php endforeach; ?>
            <a href="logout.php" class="danger"><?= icon('log-out', 20) ?><span>Keluar</span></a>
          </div>
        </details>
      </div>
    </div>
  </header>

  <nav class="bottom-bar" aria-label="Menu utama">
    <?php foreach ($navItems as $item): if (empty($item['bottom'])) continue; ?>
      <a href="<?= e($item['url']) ?>"<?= ($tab === $item['id']) ? ' aria-current="page"' : '' ?>>
        <?= icon($item['icon'], 20) ?>
        <span><?= e($item['label']) ?></span>
        <?php if (!empty($item['badge'])): ?><span class="count-dot" aria-hidden="true"><?= (int)$item['badge'] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <main class="workspace-main" id="konten">
    <div class="workspace-content">
      <?php if ($user['verification_status'] !== 'VERIFIED'): ?>
        <div class="alert-banner alert-warn" role="status">
          <div>
            <strong><?= $user['verification_status'] === 'PENDING' ? 'Akun kamu menunggu verifikasi Admin' : 'Verifikasi akun ditolak' ?></strong>
            <p>
              <?php if ($user['verification_status'] === 'PENDING'): ?>
                Kamu sudah bisa menjelajah direktori. Membuat Event, menyimpan, mengirim proposal, I'm Interested, dan Diskusi terbuka setelah akun diverifikasi.
              <?php else: ?>
                <?= !empty($user['rejection_reason']) ? 'Alasan: ' . e($user['rejection_reason']) . '. ' : '' ?>Hubungi tim Admin SponSort untuk peninjauan ulang.
              <?php endif; ?>
            </p>
          </div>
          <?php if ($role !== 'ADMIN'): ?>
            <a href="<?= e($base) ?>?tab=profile" class="btn btn-outline btn-sm">Lengkapi Profil</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
