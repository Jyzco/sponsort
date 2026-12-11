<?php
/**
 * Reusable Role-Based Workspace Sidebar & Topbar
 * Expects $user (array from current_user()) and $tab (active tab string).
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

$navItems = match ($role) {
    'EO' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'url' => 'eo.php?tab=dashboard'],
        ['id' => 'discover', 'label' => 'Cari Company', 'url' => 'eo.php?tab=discover'],
        ['id' => 'events', 'label' => 'Kelola Event', 'url' => 'eo.php?tab=events'],
        ['id' => 'proposals', 'label' => 'Proposal Terkirim', 'url' => 'eo.php?tab=proposals'],
        ['id' => 'partner_approvals', 'label' => 'Izin Partner Kami', 'url' => 'eo.php?tab=partner_approvals', 'badge' => $pendingPartnerCount],
        ['id' => 'messages', 'label' => 'Discussion Room', 'url' => 'eo.php?tab=messages'],
        ['id' => 'saved', 'label' => 'Company Tersimpan', 'url' => 'eo.php?tab=saved'],
        ['id' => 'notifications', 'label' => 'Notifikasi', 'url' => 'eo.php?tab=notifications', 'badge' => $unreadNotifs],
        ['id' => 'profile', 'label' => 'Profil & Preferensi', 'url' => 'eo.php?tab=profile'],
    ],
    'COMPANY' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'url' => 'company.php?tab=dashboard'],
        ['id' => 'discover', 'label' => 'Cari Event', 'url' => 'company.php?tab=discover'],
        ['id' => 'proposals', 'label' => 'Proposal Masuk', 'url' => 'company.php?tab=proposals'],
        ['id' => 'messages', 'label' => 'Discussion Room', 'url' => 'company.php?tab=messages'],
        ['id' => 'saved', 'label' => 'Event Tersimpan', 'url' => 'company.php?tab=saved'],
        ['id' => 'notifications', 'label' => 'Notifikasi', 'url' => 'company.php?tab=notifications', 'badge' => $unreadNotifs],
        ['id' => 'profile', 'label' => 'Profil & Partner Kami', 'url' => 'company.php?tab=profile'],
    ],
    default => [
        ['id' => 'dashboard', 'label' => 'Overview Platform', 'url' => 'admin.php?tab=dashboard'],
        ['id' => 'verifications', 'label' => 'Verifikasi Akun', 'url' => 'admin.php?tab=verifications', 'badge' => $pendingVerifCount],
        ['id' => 'master_data', 'label' => 'Master Data Lookup', 'url' => 'admin.php?tab=master_data'],
        ['id' => 'data_management', 'label' => 'Data Management (24 Tabel)', 'url' => 'admin.php?tab=data_management'],
    ],
};

$roleLabel = match ($role) {
    'EO' => 'Event Organizer',
    'COMPANY' => 'Company / Sponsor',
    'ADMIN' => 'Admin Verifikasi',
    default => $role,
};
$vBadge = verification_badge($user['verification_status']);
?>
<div class="app-shell">
  <aside class="sidebar" id="appSidebar">
    <div class="sidebar-top">
      <a href="index.php" class="brand">
        <span class="brand-mark">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>
        </span>
        <span>SponSort<span class="brand-dot">.</span></span>
      </a>
      <button type="button" class="mobile-only btn-icon" onclick="toggleSidebar()" aria-label="Tutup Menu">&times;</button>
    </div>

    <div class="sidebar-user">
      <div class="avatar avatar-<?= e($user['avatar_color']) ?>"><?= e(initials($user['name'])) ?></div>
      <div class="sidebar-user-meta">
        <div class="strong truncate"><?= e($user['name']) ?></div>
        <div class="small muted"><?= e($roleLabel) ?></div>
        <span class="pill <?= e($vBadge['class']) ?> pill-xs mt-4"><?= e($vBadge['label']) ?></span>
      </div>
    </div>

    <nav class="sidebar-nav" aria-label="Navigasi Workspace">
      <?php foreach ($navItems as $item): ?>
        <a href="<?= e($item['url']) ?>" class="nav-link <?= ($tab === $item['id']) ? 'active' : '' ?>">
          <span><?= e($item['label']) ?></span>
          <?php if (!empty($item['badge'])): ?>
            <span class="nav-badge"><?= (int)$item['badge'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
      <a href="sdg.php" class="nav-link small">SDG Alignment (SDG 8 &amp; 17)</a>
      <a href="index.php" class="nav-link small">Halaman Utama</a>
      <a href="logout.php" class="nav-link small text-danger">Keluar (Logout)</a>
    </div>
  </aside>

  <main class="workspace-main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="mobile-only btn btn-outline btn-sm" onclick="toggleSidebar()">☰ Menu</button>
        <div class="topbar-crumb">
          <span class="mono small muted">SPONSORT / <?= e($role) ?></span>
        </div>
      </div>
      <div class="topbar-actions">
        <a href="sdg.php" class="btn btn-outline btn-sm">Dampak SDG</a>
        <?php if ($role !== 'ADMIN'): ?>
          <a href="<?= e(role_workspace_url($role)) ?>?tab=notifications" class="btn btn-outline btn-sm">
            Notifikasi <?php if ($unreadNotifs > 0): ?><span class="nav-badge"><?= $unreadNotifs ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
        <a href="login.php" class="btn btn-outline btn-sm" title="Ganti akun atau uji peran lain">Ganti Akun</a>
      </div>
    </header>

    <div class="workspace-content">
      <?php if ($user['verification_status'] !== 'VERIFIED'): ?>
        <div class="alert-banner alert-warn mb-16">
          <div>
            <strong>Akun dalam Mode Explore (Status: <?= e($user['verification_status']) ?>)</strong>
            <p class="small mb-0">
              <?php if ($user['verification_status'] === 'PENDING'): ?>
                Anda sudah dapat menjelajahi direktori publik. Fitur membuat Event, Save, kirim Proposal PDF, I'm Interested, dan Discussion Room terbuka otomatis setelah Admin memverifikasi akun Anda.
              <?php else: ?>
                Verifikasi akun ditolak<?= !empty($user['rejection_reason']) ? ': ' . e($user['rejection_reason']) : '.' ?> Hubungi tim Admin SponSort untuk peninjauan ulang.
              <?php endif; ?>
            </p>
          </div>
          <a href="login.php" class="btn btn-outline btn-sm">Uji Persetujuan via Admin</a>
        </div>
      <?php endif; ?>
