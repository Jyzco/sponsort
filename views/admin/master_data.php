<?php
// View pengelolaan master data (tambah dan aktif/nonaktifkan item lookup).

/** @var array<string, array{pk: string, label: string}> $lookupMap Disiapkan oleh admin.php */
?>

<div class="page-head">
  <div>
    <h1>Master data</h1>
    <p>Daftar pilihan seperti kategori, industri, minat, dan tujuan. Item yang dinonaktifkan tidak muncul lagi di formulir.</p>
  </div>
</div>

<div class="grid-2">
  <?php foreach ($lookupMap as $tbl => $meta):
    $pk = $meta['pk'];
    $rows = db_fetch_all("SELECT `$pk` AS id, name, is_active FROM `$tbl` ORDER BY `$pk` ASC");
  ?>
    <div class="card">
      <div class="card-head">
        <h2 style="font-size:20px"><?= e($meta['label']) ?></h2>
        <span class="pill pill-sdg pill-xs"><?= count($rows) ?> item</span>
      </div>

      <form method="post" action="admin.php?tab=master_data" class="row gap-8 mb-12">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_lookup" />
        <input type="hidden" name="table" value="<?= e($tbl) ?>" />
        <label for="add_<?= e($tbl) ?>" class="sr-only">Item baru untuk <?= e($meta['label']) ?></label>
        <input type="text" id="add_<?= e($tbl) ?>" name="name" required placeholder="Item baru" style="flex:1;min-width:0" />
        <button type="submit" class="btn btn-primary btn-sm"><?= icon('plus', 18) ?>Tambah</button>
      </form>

      <div class="list-rows lookup-list">
        <?php foreach ($rows as $r): ?>
          <div class="list-row">
            <div class="list-row-main"><b class="<?= (int)$r['is_active'] === 0 ? 'muted' : '' ?>" style="font-weight:400"><?= e($r['name']) ?></b><?php if ((int)$r['is_active'] === 0): ?><span>Nonaktif</span><?php endif; ?></div>
            <form method="post" action="admin.php?tab=master_data">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_lookup" />
              <input type="hidden" name="table" value="<?= e($tbl) ?>" />
              <input type="hidden" name="item_id" value="<?= (int)$r['id'] ?>" />
              <button type="submit" class="btn btn-light btn-xs">
                <?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>