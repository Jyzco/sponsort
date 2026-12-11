<?php
/**
 * EO Private Saved Companies View (BR-06: private bookmarking without notifications)
 */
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
    <h1>Company Tersimpan (Privat)</h1>
    <p class="muted small mb-0">Bookmark pribadi untuk prospek sponsor. Company tidak menerima notifikasi saat Anda menyimpannya.</p>
  </div>
  <a href="eo.php?tab=discover" class="btn btn-primary btn-sm">Jelajahi Company Lain</a>
</div>

<?php if (empty($savedCompanies)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Company Tersimpan</h3>
    <p class="muted small mb-0">Klik tombol bintang pada daftar Company untuk menyimpan prospek sponsorship Anda.</p>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($savedCompanies as $c): ?>
      <div class="card entity-card">
        <div class="space-between align-start gap-8">
          <div class="row gap-12 align-center">
            <div class="avatar avatar-<?= e($c['avatar_color'] ?: 'green') ?>"><?= e(initials($c['name'])) ?></div>
            <div>
              <h3 class="mb-0"><?= e($c['name']) ?></h3>
              <div class="small muted"><?= e($c['industry']) ?> &middot; <?= e($c['location']) ?></div>
            </div>
          </div>
          <button type="button" class="btn-icon-pill" title="Hapus dari tersimpan"
                  onclick="toggleSaveAjax(this, 'toggle_save_company', 'company_id', <?= (int)$c['company_id'] ?>, true)">
            &#9733;
          </button>
        </div>
        <p class="small muted mt-12"><?= e(mb_strimwidth($c['description'], 0, 110, '...')) ?></p>
        <div class="small muted">Disimpan <?= format_date_id($c['saved_at']) ?></div>
        <a href="eo.php?tab=discover&company_id=<?= (int)$c['company_id'] ?>" class="btn btn-primary btn-sm w-full mt-12">Buka Profil &amp; Kirim Proposal</a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
