<?php

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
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

<?php if ($showNewForm): ?>
  <a href="eo.php?tab=events" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Event Saya</a>
  <div class="page-head">
    <div>
      <h1><?= $editEvent ? 'Edit Event' : 'Buat Event' ?></h1>
      <p><?= $editEvent ? e($editEvent['name']) : 'Isi detail Event supaya Company bisa menilai kecocokannya.' ?></p>
    </div>
  </div>

  <div class="layout-aside">
    <form method="post" action="eo.php?tab=events" class="card" id="eventForm" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_event_item" />
      <input type="hidden" name="event_id" value="<?= (int)($editEvent['event_id'] ?? 0) ?>" />

      <div class="form-section">
        <h2>Info Event</h2>
        <div class="form-grid">
          <div class="field span-2">
            <label for="evName">Nama Event</label>
            <input type="text" id="evName" name="name" required value="<?= e($editEvent['name'] ?? '') ?>" placeholder="Contoh: Nusantara Tech &amp; Sustainability Expo 2027" />
          </div>
          <div class="field span-2">
            <label for="evDesc">Deskripsi</label>
            <textarea id="evDesc" name="description" rows="4" required placeholder="Konsep acara, agenda utama, dan nilai untuk sponsor"><?= e($editEvent['description'] ?? '') ?></textarea>
          </div>
          <?php $coverUrl = event_cover_upload_url($editEvent['cover_ref'] ?? null); ?>
          <div class="field span-2 cover-field" data-cover-field data-max-bytes="<?= MAX_EVENT_COVER_BYTES ?>">
            <label for="evCover">Foto Event <span class="muted">(opsional)</span></label>
            <input type="file" id="evCover" name="event_cover" class="sr-only" tabindex="-1" accept="image/jpeg,image/png,image/webp" aria-describedby="evCoverHint" data-cover-input />
            <input type="hidden" name="remove_cover" value="0" data-cover-remove-flag />
            <div class="cover-upload">
              <div class="cover-drop<?= $coverUrl ? ' has-image' : '' ?>" data-cover-drop>
                <img src="<?= e($coverUrl ?? '') ?>" alt="" width="192" height="108" data-cover-preview<?= $coverUrl ? '' : ' hidden' ?> />
                <span class="cover-drop-empty" data-cover-empty<?= $coverUrl ? ' hidden' : '' ?>><?= icon('upload', 28) ?></span>
              </div>
              <div class="cover-upload-side">
                <div class="cover-upload-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-cover-pick aria-describedby="evCoverHint"><?= icon('image', 18) ?><span data-cover-pick-text><?= $coverUrl ? 'Ganti Foto' : 'Pilih Foto' ?></span></button>
                  <button type="button" class="btn btn-danger-outline btn-sm" data-cover-remove<?= $coverUrl ? '' : ' hidden' ?>><?= icon('trash', 18) ?>Hapus Foto</button>
                </div>
                <span class="hint" id="evCoverHint">JPG, PNG, atau WEBP, maks. 5 MB. Tanpa foto, Event memakai ikon kalender.</span>
                <span class="field-error" data-cover-error role="alert" hidden></span>
              </div>
            </div>
          </div>
          <div class="field">
            <label for="evCity">Kota</label>
            <input type="text" id="evCity" name="location" list="cityEvList" required value="<?= e($editEvent['location'] ?? ($user['location'] ?: 'Jakarta')) ?>" />
            <datalist id="cityEvList"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="field">
            <label for="evStatus">Status</label>
            <select id="evStatus" name="event_status">
              <option value="PUBLISHED" <?= (($editEvent['event_status'] ?? 'PUBLISHED') === 'PUBLISHED') ? 'selected' : '' ?>>Dipublikasikan</option>
              <option value="DRAFT" <?= (($editEvent['event_status'] ?? '') === 'DRAFT') ? 'selected' : '' ?>>Draf</option>
              <option value="CLOSED" <?= (($editEvent['event_status'] ?? '') === 'CLOSED') ? 'selected' : '' ?>>Selesai</option>
            </select>
          </div>
          <div class="field">
            <label for="evStart">Tanggal mulai</label>
            <input type="date" id="evStart" name="start_date" required value="<?= e($editEvent['start_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" />
          </div>
          <div class="field">
            <label for="evEnd">Tanggal selesai</label>
            <input type="date" id="evEnd" name="end_date" required value="<?= e($editEvent['end_date'] ?? date('Y-m-d', strtotime('+31 days'))) ?>" />
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Sponsorship</h2>
        <div class="form-grid">
          <div class="field">
            <label for="evMode">Mode</label>
            <select id="evMode" name="sponsorship_mode">
              <option value="AGGREGATE" <?= (($editEvent['sponsorship_mode'] ?? 'AGGREGATE') === 'AGGREGATE') ? 'selected' : '' ?>>Beberapa sponsor</option>
              <option value="SINGLE" <?= (($editEvent['sponsorship_mode'] ?? '') === 'SINGLE') ? 'selected' : '' ?>>Satu sponsor utama</option>
            </select>
          </div>
          <div class="field">
            <label for="evFund">Target dana (IDR)</label>
            <input type="number" id="evFund" name="funding_target" min="0" step="500000" inputmode="numeric" value="<?= (int)($editEvent['funding_target'] ?? 25000000) ?>" />
          </div>
          <div class="field">
            <label for="evAtt">Perkiraan peserta</label>
            <input type="number" id="evAtt" name="estimated_attendees" min="0" inputmode="numeric" value="<?= (int)($editEvent['estimated_attendees'] ?? 500) ?>" />
          </div>
          <div class="field">
            <label for="evSdg">Fokus SDG</label>
            <select id="evSdg" name="sdg_goal">
              <?php foreach (SDG_GOALS as $sg): ?>
                <option value="<?= e($sg) ?>" <?= (($editEvent['sdg_goal'] ?? '') === $sg) ? 'selected' : '' ?>><?= e($sg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="evType">Bentuk sponsorship</label>
            <input type="text" id="evType" name="sponsorship_type" value="<?= e($editEvent['sponsorship_type'] ?? '') ?>" placeholder="Dana tunai, booth, produk" />
          </div>
          <div class="field">
            <label for="evCrit">Brand yang dicari</label>
            <input type="text" id="evCrit" name="event_criteria" value="<?= e($editEvent['event_criteria'] ?? '') ?>" placeholder="Teknologi, FMCG, sustainability" />
          </div>
          <div class="field">
            <label for="evBen">Benefit untuk sponsor</label>
            <textarea id="evBen" name="benefits" rows="3" placeholder="Logo di panggung, booth 3×3 m, data peserta opt-in"><?= e($editEvent['benefits'] ?? '') ?></textarea>
          </div>
          <div class="field">
            <label for="evReq">Syarat untuk sponsor</label>
            <textarea id="evReq" name="requirements" rows="3" placeholder="Logo vektor H-14, konfirmasi paket"><?= e($editEvent['requirements'] ?? '') ?></textarea>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Kategori dan audiens</h2>
        <fieldset class="field" style="border:0;padding:0;margin:0 0 16px" aria-labelledby="lblCat">
          <span class="label" id="lblCat" style="font-size:15px;font-weight:500">Kategori Event, pilih minimal 1</span>
          <div class="chip-check-grid mt-8">
            <?php foreach ($categories as $cat): $cid = (int)$cat['category_id']; ?>
              <label class="chip-check"><input type="checkbox" name="categories[]" value="<?= $cid ?>" <?= in_array($cid, $editCats, true) ? 'checked' : '' ?> /><span><?= e($cat['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <fieldset class="field" style="border:0;padding:0;margin:0" aria-labelledby="lblAud">
          <span class="label" id="lblAud" style="font-size:15px;font-weight:500">Target audiens, pilih minimal 1</span>
          <div class="chip-check-grid mt-8">
            <?php foreach ($audiences as $aud): $aid = (int)$aud['audience_id']; ?>
              <label class="chip-check"><input type="checkbox" name="audiences[]" value="<?= $aid ?>" <?= in_array($aid, $editAuds, true) ? 'checked' : '' ?> /><span><?= e($aud['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
      </div>

      <div class="form-section">
        <h2>PIC Event <span class="muted" style="font-weight:400;font-size:16px">(opsional)</span></h2>
        <div class="form-grid">
          <div class="field">
            <label for="evPic">Nama PIC</label>
            <input type="text" id="evPic" name="pic_name" value="<?= e($editEvent['pic_name'] ?? ($user['profile']['pic_name'] ?? '')) ?>" />
          </div>
          <div class="field">
            <label for="evPicC">Kontak PIC</label>
            <input type="text" id="evPicC" name="pic_contact" value="<?= e($editEvent['pic_contact'] ?? ($user['profile']['pic_contact'] ?? '')) ?>" />
          </div>
        </div>
        <label class="checkbox-inline mt-8">
          <input type="checkbox" name="show_contact" value="1" <?= !empty($editEvent['show_contact']) ? 'checked' : '' ?> />
          <span>Tampilkan PIC di halaman Event</span>
        </label>
      </div>

      <div class="form-actions">
        <a href="eo.php?tab=events" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary"><?= $editEvent ? 'Simpan Perubahan' : 'Publikasikan Event' ?></button>
      </div>
    </form>

    <aside class="focus-card" aria-label="Tips">
      <h2>Supaya mudah ditemukan</h2>
      <p>Company mencari berdasarkan kota, kategori, dan audiens. Isi bagian itu selengkap mungkin.</p>
      <div class="follow-row"><?= icon('check', 20) ?><div><b>Judul jelas</b><span>Sebut jenis acara dan tahunnya</span></div>
      </div>
      <div class="follow-row"><?= icon('check', 20) ?><div><b>Benefit konkret</b><span>Tulis bentuk eksposur yang didapat sponsor</span></div>
      </div>
      <div class="follow-row"><?= icon('check', 20) ?><div><b>Status Dipublikasikan</b><span>Draf tidak tampil di pencarian Company</span></div>
      </div>
    </aside>
  </div>

<?php else: ?>

  <div class="page-head">
    <div>
      <h1>Event saya</h1>
      <p><?= count($myEvents) ?> Event. Event dengan proposal tidak bisa dihapus.</p>
    </div>
    <a href="eo.php?tab=events&amp;new=1" class="btn btn-primary"><?= icon('plus', 20) ?>Buat Event</a>
  </div>

  <?php if (empty($myEvents)): ?>
    <div class="card empty-state">
      <span class="empty-icon"><?= icon('calendar', 86) ?></span>
      <h2>Belum ada Event</h2>
      <p>Buat Event pertama supaya bisa ditemukan Company dan dipakai saat mengirim proposal.</p>
      <a href="eo.php?tab=events&amp;new=1" class="btn btn-primary btn-empty">Buat Event</a>
    </div>
  <?php else: ?>
    <div class="result-list">
      <?php foreach ($myEvents as $ev): ?>
        <article class="result-row event-row">
          <div class="result-who">
            <?= date_stack($ev['start_date']) ?>
            <?= event_thumb('', $ev) ?>
            <div class="list-row-main">
              <h3><?= e($ev['name']) ?></h3>
              <p><?= e($ev['location']) ?> · <?= e(format_date_id($ev['start_date'])) ?>–<?= e(format_date_id($ev['end_date'])) ?></p>
            </div>
          </div>
          <div class="result-meta"><b><?= format_rupiah($ev['funding_target']) ?></b><?= $ev['sponsorship_mode'] === 'SINGLE' ? 'Satu sponsor utama' : 'Beberapa sponsor' ?></div>
          <div class="result-meta"><?= status_badge($ev['event_status']) ?><div class="mt-4"><?= (int)$ev['prop_count'] ?> proposal</div>
          </div>
          <div class="result-actions">
            <a href="eo.php?tab=events&amp;edit=<?= (int)$ev['event_id'] ?>" class="btn btn-light btn-sm"><?= icon('pencil', 18) ?>Edit</a>
            <?php if ((int)$ev['prop_count'] === 0): ?>
              <button type="button" class="btn btn-danger-outline btn-sm" data-open-dialog="hapusEvent<?= (int)$ev['event_id'] ?>">Hapus</button>
              <dialog class="modal" id="hapusEvent<?= (int)$ev['event_id'] ?>" aria-labelledby="hapusJudul<?= (int)$ev['event_id'] ?>">
                <div class="modal-head">
                  <h2 id="hapusJudul<?= (int)$ev['event_id'] ?>">Hapus <?= e($ev['name']) ?>?</h2>
                </div>
                <p class="modal-text">Event akan hilang dari pencarian Company. Tindakan ini tidak bisa dibatalkan.</p>
                <form method="post" action="eo.php?tab=events" class="modal-actions">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_event" />
                  <input type="hidden" name="event_id" value="<?= (int)$ev['event_id'] ?>" />
                  <button type="button" class="btn btn-light" data-close-dialog>Batal</button>
                  <button type="submit" class="btn btn-danger">Hapus Event</button>
                </form>
              </dialog>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>