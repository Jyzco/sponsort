<?php
/**
 * Admin Lookup Master Data Manager (7 Lookup Tables from Physical Design §2.3)
 */
?>

<div class="page-head">
  <div>
    <h1>Master Data Lookup</h1>
    <p class="muted small mb-0">Sesuai Physical Design §2.3: kategori, industri, minat, dan objektif dikelola sebagai tabel lookup agar fleksibel tanpa mengubah skema.</p>
  </div>
</div>

<div class="grid-2">
  <?php foreach ($lookupMap as $tbl => $meta):
    $pk = $meta['pk'];
    $rows = db_fetch_all("SELECT `$pk` AS id, name, is_active FROM `$tbl` ORDER BY `$pk` ASC");
  ?>
    <div class="card">
      <div class="space-between mb-12">
        <h3 class="mb-0"><?= e($meta['label']) ?></h3>
        <span class="mono small muted"><?= e($tbl) ?></span>
      </div>

      <form method="post" action="admin.php?tab=master_data" class="row gap-8 mb-12">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_lookup" />
        <input type="hidden" name="table" value="<?= e($tbl) ?>" />
        <input type="text" name="name" required placeholder="Tambah item baru..." style="flex:1" />
        <button type="submit" class="btn btn-primary btn-sm">+ Tambah</button>
      </form>

      <div class="stack gap-6">
        <?php foreach ($rows as $r): ?>
          <div class="space-between small" style="padding:6px 10px;border:1px solid var(--border);border-radius:10px">
            <span class="<?= (int)$r['is_active'] === 0 ? 'muted' : '' ?>">
              <?= e($r['name']) ?> <?= (int)$r['is_active'] === 0 ? '(Nonaktif)' : '' ?>
            </span>
            <form method="post" action="admin.php?tab=master_data">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_lookup" />
              <input type="hidden" name="table" value="<?= e($tbl) ?>" />
              <input type="hidden" name="item_id" value="<?= (int)$r['id'] ?>" />
              <button type="submit" class="btn btn-outline btn-xs">
                <?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
