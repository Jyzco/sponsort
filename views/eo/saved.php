<?php
// View daftar Company yang disimpan secara privat oleh EO.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];

$savedCompanies = db_fetch_all(
  'SELECT v.*, sc.saved_at,
            GROUP_CONCAT(DISTINCT si.name SEPARATOR ", ") AS interest_names
     FROM saved_company sc
     JOIN v_company_discovery v ON v.company_id = sc.company_id
     LEFT JOIN company_interest ci ON ci.company_id = v.company_id
     LEFT JOIN sponsorship_interest si ON si.interest_id = ci.interest_id
     WHERE sc.eo_id = ?
     GROUP BY v.company_id, sc.saved_at
     ORDER BY sc.saved_at DESC',
  'i',
  [$uid]
);
?>

<div class="page-head">
  <div>
    <h1>Company tersimpan</h1>
    <p>Hanya kamu yang bisa melihat daftar ini. Company tidak diberi tahu saat kamu menyimpannya.</p>
  </div>
  <a href="eo.php?tab=discover" class="btn btn-light"><?= icon('search', 20) ?>Cari Company</a>
</div>

<?php if (empty($savedCompanies)): ?>
  <div class="card empty-state">
    <span class="empty-icon"><?= icon('bookmark', 86) ?></span>
    <h2>Belum ada Company tersimpan</h2>
    <p>Tekan ikon simpan di hasil pencarian supaya Company mudah dibuka lagi.</p>
    <a href="eo.php?tab=discover" class="btn btn-primary btn-empty">Cari Company</a>
  </div>
<?php else: ?>
  <div class="result-list">
    <?php foreach ($savedCompanies as $c): ?>
      <article class="result-row">
        <div class="result-who">
          <?= entity_photo_url($c['name']) ? event_thumb('lg', $c['name'], 'building') : entity_avatar($c['name'], $c['logo_ref'] ?? null, 'md') ?>
          <div class="list-row-main">
            <h3><a href="eo.php?tab=discover&amp;company_id=<?= (int)$c['company_id'] ?>" style="color:inherit"><?= e($c['name']) ?></a></h3>
            <p><?= e($c['industry']) ?> · <?= e($c['location']) ?></p>
          </div>
        </div>
        <div class="result-meta"><b>Minat</b><?= e(mb_strimwidth($c['interest_names'] ?: '-', 0, 70, '…')) ?></div>
        <div class="result-meta"><b>Disimpan</b><?= e(format_date_id($c['saved_at'])) ?></div>
        <div class="result-actions">
          <button type="button" class="btn-icon-pill" aria-pressed="true" aria-label="Hapus <?= e($c['name']) ?> dari tersimpan"
            onclick="toggleSaveAjax(this, 'toggle_save_company', 'company_id', <?= (int)$c['company_id'] ?>, true)"><?= icon('bookmark', 20) ?></button>
          <a href="eo.php?tab=discover&amp;company_id=<?= (int)$c['company_id'] ?>" class="btn btn-primary btn-sm">Lihat Profil</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>