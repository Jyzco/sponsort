<?php
/**
 * EO Event Manager (Create, Read, Update, Delete with Proposal Guard)
 */
$uid = (int)$user['user_id'];
$editId = (int)($_GET['edit'] ?? 0);
$showNewForm = !empty($_GET['new']) || $editId > 0;

$editEvent = null;
$editCats = [];
$editAuds = [];
if ($editId > 0) {
    $editEvent = db_fetch_one('SELECT * FROM event WHERE event_id = ? AND eo_id = ?', 'ii', [$editId, $uid]);
    if ($editEvent) {
        $editCats = array_map('intval', array_column(db_fetch_all('SELECT category_id FROM event_event_category WHERE event_id = ?', 'i', [$editId]), 'category_id'));
        $editAuds = array_map('intval', array_column(db_fetch_all('SELECT audience_id FROM event_target_audience WHERE event_id = ?', 'i', [$editId]), 'audience_id'));
    }
}

$categories = db_fetch_all('SELECT category_id, name FROM event_category WHERE is_active = 1 ORDER BY category_id');
$audiences = db_fetch_all('SELECT audience_id, name FROM target_audience WHERE is_active = 1 ORDER BY audience_id');

$myEvents = db_fetch_all(
    'SELECT e.*,
            GROUP_CONCAT(DISTINCT ec.name SEPARATOR ", ") AS cat_names,
            GROUP_CONCAT(DISTINCT ta.name SEPARATOR ", ") AS aud_names,
            (SELECT COUNT(*) FROM proposal p WHERE p.event_id = e.event_id) AS prop_count
     FROM event e
     LEFT JOIN event_event_category eec ON eec.event_id = e.event_id
     LEFT JOIN event_category ec ON ec.category_id = eec.category_id
     LEFT JOIN event_target_audience eta ON eta.event_id = e.event_id
     LEFT JOIN target_audience ta ON ta.audience_id = eta.audience_id
     WHERE e.eo_id = ?
     GROUP BY e.event_id
     ORDER BY e.created_at DESC',
    'i',
    [$uid]
);
?>

<div class="page-head">
  <div>
    <h1>Kelola Event Saya</h1>
    <p class="muted small mb-0">Satu EO dapat membuat banyak Event dengan mode Single (1 sponsor) atau Aggregate (multi-sponsor).</p>
  </div>
  <?php if (!$showNewForm): ?>
    <a href="eo.php?tab=events&new=1" class="btn btn-primary btn-sm">+ Tambah Event Baru</a>
  <?php else: ?>
    <a href="eo.php?tab=events" class="btn btn-outline btn-sm">Tutup Form</a>
  <?php endif; ?>
</div>

<?php if ($showNewForm): ?>
  <div class="card mb-24">
    <h3><?= $editEvent ? 'Edit Event: ' . e($editEvent['name']) : 'Buat Event Sponsorship Baru' ?></h3>
    <form method="post" action="eo.php?tab=events" class="stack mt-14">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_event_item" />
      <input type="hidden" name="event_id" value="<?= (int)($editEvent['event_id'] ?? 0) ?>" />

      <div class="grid-2">
        <div class="field">
          <label>Nama Event *</label>
          <input type="text" name="name" required value="<?= e($editEvent['name'] ?? '') ?>" placeholder="Contoh: Nusantara Tech & Sustainability Expo 2027" />
        </div>
        <div class="field">
          <label>Kota / Daerah Pelaksanaan (BR-16) *</label>
          <input type="text" name="location" list="cityEvList" required value="<?= e($editEvent['location'] ?? ($user['location'] ?: 'Jakarta')) ?>" />
          <datalist id="cityEvList"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
        </div>
      </div>

      <div class="grid-4">
        <div class="field">
          <label>Tanggal Mulai *</label>
          <input type="date" name="start_date" required value="<?= e($editEvent['start_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" />
        </div>
        <div class="field">
          <label>Tanggal Selesai *</label>
          <input type="date" name="end_date" required value="<?= e($editEvent['end_date'] ?? date('Y-m-d', strtotime('+31 days'))) ?>" />
        </div>
        <div class="field">
          <label>Mode Sponsorship *</label>
          <select name="sponsorship_mode">
            <option value="AGGREGATE" <?= (($editEvent['sponsorship_mode'] ?? 'AGGREGATE') === 'AGGREGATE') ? 'selected' : '' ?>>AGGREGATE (Multi Sponsor)</option>
            <option value="SINGLE" <?= (($editEvent['sponsorship_mode'] ?? '') === 'SINGLE') ? 'selected' : '' ?>>SINGLE (1 Sponsor Utama)</option>
          </select>
        </div>
        <div class="field">
          <label>Status Event *</label>
          <select name="event_status">
            <option value="PUBLISHED" <?= (($editEvent['event_status'] ?? 'PUBLISHED') === 'PUBLISHED') ? 'selected' : '' ?>>PUBLISHED</option>
            <option value="DRAFT" <?= (($editEvent['event_status'] ?? '') === 'DRAFT') ? 'selected' : '' ?>>DRAFT</option>
            <option value="CLOSED" <?= (($editEvent['event_status'] ?? '') === 'CLOSED') ? 'selected' : '' ?>>CLOSED</option>
          </select>
        </div>
      </div>

      <div class="grid-3">
        <div class="field">
          <label>Target Pendanaan (IDR)</label>
          <input type="number" name="funding_target" min="0" step="500000" value="<?= (int)($editEvent['funding_target'] ?? 25000000) ?>" />
        </div>
        <div class="field">
          <label>Perkiraan Jumlah Peserta</label>
          <input type="number" name="estimated_attendees" min="0" value="<?= (int)($editEvent['estimated_attendees'] ?? 500) ?>" />
        </div>
        <div class="field">
          <label>Fokus SDG Event *</label>
          <select name="sdg_goal">
            <?php foreach (SDG_GOALS as $sg): ?>
              <option value="<?= e($sg) ?>" <?= (($editEvent['sdg_goal'] ?? '') === $sg) ? 'selected' : '' ?>><?= e($sg) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label>Deskripsi Event *</label>
        <textarea name="description" rows="3" required placeholder="Jelaskan konsep acara, agenda utama, dan nilai yang ditawarkan..."><?= e($editEvent['description'] ?? '') ?></textarea>
      </div>

      <div class="grid-2">
        <div class="field">
          <label>Kategori Event (pilih min. 1) *</label>
          <div class="chip-check-grid mt-4">
            <?php foreach ($categories as $cat): $cid = (int)$cat['category_id']; ?>
              <label class="chip-check">
                <input type="checkbox" name="categories[]" value="<?= $cid ?>" <?= in_array($cid, $editCats, true) ? 'checked' : '' ?> />
                <span><?= e($cat['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="field">
          <label>Target Audiens (pilih min. 1) *</label>
          <div class="chip-check-grid mt-4">
            <?php foreach ($audiences as $aud): $aid = (int)$aud['audience_id']; ?>
              <label class="chip-check">
                <input type="checkbox" name="audiences[]" value="<?= $aid ?>" <?= in_array($aid, $editAuds, true) ? 'checked' : '' ?> />
                <span><?= e($aud['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label>Bentuk / Jenis Sponsorship</label>
          <input type="text" name="sponsorship_type" value="<?= e($editEvent['sponsorship_type'] ?? '') ?>" placeholder="Contoh: Dana Tunai, Booth Aktivasi, In-Kind Produk" />
        </div>
        <div class="field">
          <label>Kriteria Brand Sponsor yang Dicari</label>
          <input type="text" name="event_criteria" value="<?= e($editEvent['event_criteria'] ?? '') ?>" placeholder="Contoh: Teknologi, FMCG, Sustainability" />
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label>Benefit yang Ditawarkan ke Sponsor</label>
          <textarea name="benefits" rows="2" placeholder="Penempatan logo panggung, booth 3x3m, database peserta opt-in..."><?= e($editEvent['benefits'] ?? '') ?></textarea>
        </div>
        <div class="field">
          <label>Syarat &amp; Ketentuan Sponsor</label>
          <textarea name="requirements" rows="2" placeholder="Materi logo vektor H-14, konfirmasi paket..."><?= e($editEvent['requirements'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="grid-3 align-center">
        <div class="field">
          <label>Nama PIC Event (Opsional)</label>
          <input type="text" name="pic_name" value="<?= e($editEvent['pic_name'] ?? ($user['profile']['pic_name'] ?? '')) ?>" />
        </div>
        <div class="field">
          <label>Kontak PIC Event (Opsional)</label>
          <input type="text" name="pic_contact" value="<?= e($editEvent['pic_contact'] ?? ($user['profile']['pic_contact'] ?? '')) ?>" />
        </div>
        <label class="checkbox-inline mt-14">
          <input type="checkbox" name="show_contact" value="1" <?= !empty($editEvent['show_contact']) ? 'checked' : '' ?> />
          <span class="small">Tampilkan PIC pada listing publik</span>
        </label>
      </div>

      <div class="row gap-8">
        <button type="submit" class="btn btn-primary"><?= $editEvent ? 'Simpan Perubahan Event' : 'Publikasikan Event' ?></button>
        <a href="eo.php?tab=events" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<?php if (empty($myEvents)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Event</h3>
    <p class="muted small">Buat Event pertama Anda agar dapat ditemukan Company dan dikaitkan saat mengirim proposal.</p>
    <a href="eo.php?tab=events&new=1" class="btn btn-primary btn-sm">+ Buat Event Baru</a>
  </div>
<?php else: ?>
  <div class="grid-2">
    <?php foreach ($myEvents as $ev): ?>
      <div class="card">
        <div class="space-between gap-8">
          <div class="row gap-8 wrap">
            <span class="pill <?= $ev['event_status'] === 'PUBLISHED' ? 'pill-accepted' : ($ev['event_status'] === 'DRAFT' ? 'pill-review' : 'pill-muted') ?> pill-xs">
              <?= e($ev['event_status']) ?>
            </span>
            <span class="pill pill-info pill-xs"><?= e($ev['sponsorship_mode']) ?> MODE</span>
            <span class="pill pill-sdg pill-xs"><?= e($ev['sdg_goal']) ?></span>
          </div>
          <span class="mono small muted"><?= (int)$ev['prop_count'] ?> Proposal</span>
        </div>

        <h3 class="mt-8 mb-0"><?= e($ev['name']) ?></h3>
        <div class="small muted mt-4">
          <?= e($ev['location']) ?> &middot; <?= format_date_id($ev['start_date']) ?> s.d. <?= format_date_id($ev['end_date']) ?>
          &middot; Target: <strong><?= format_rupiah($ev['funding_target']) ?></strong>
        </div>
        <p class="small muted mt-8"><?= e(mb_strimwidth($ev['description'], 0, 150, '...')) ?></p>
        <div class="small muted">
          <strong>Kategori:</strong> <?= e($ev['cat_names'] ?: '-') ?> &middot;
          <strong>Audiens:</strong> <?= e($ev['aud_names'] ?: '-') ?>
        </div>

        <div class="row gap-8 mt-14 wrap">
          <a href="eo.php?tab=events&edit=<?= (int)$ev['event_id'] ?>" class="btn btn-outline btn-sm">Edit Event</a>
          <?php if ((int)$ev['prop_count'] === 0): ?>
            <form method="post" action="eo.php?tab=events" onsubmit="return confirm('Hapus event ini?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_event" />
              <input type="hidden" name="event_id" value="<?= (int)$ev['event_id'] ?>" />
              <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
