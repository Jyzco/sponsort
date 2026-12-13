<?php
// View daftar event milik EO beserta form tambah/ubah event dan unggah cover.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];
$editId = (int)($_GET['edit'] ?? 0);
$showNewForm = !empty($_GET['new']) || $editId > 0;
$formState = $formState ?? [];
$evOld = $formState['event_old'] ?? null;
$evErr = $formState['event_errors'] ?? [];
$oversizeErr = (string)($formState['oversize_error'] ?? '');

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
            (SELECT COUNT(*) FROM proposal p WHERE p.event_id = e.event_id) AS prop_count,
            (SELECT COUNT(*) FROM conversation c WHERE c.event_id = e.event_id) AS conv_count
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

<?php if ($showNewForm):
  $formEventId = (int)($editEvent['event_id'] ?? ($evOld['event_id'] ?? 0));
  $formAction = 'eo.php?tab=events&' . ($formEventId > 0 ? 'edit=' . $formEventId : 'new=1');

  $valName = $evOld !== null ? (string)$evOld['name'] : (string)($editEvent['name'] ?? '');
  $valDesc = $evOld !== null ? (string)$evOld['description'] : (string)($editEvent['description'] ?? '');
  $valLoc = $evOld !== null ? (string)$evOld['location'] : (string)($editEvent['location'] ?? ($user['location'] ?: 'Jakarta'));
  $valStatus = $evOld !== null ? (string)$evOld['event_status'] : (string)($editEvent['event_status'] ?? 'PUBLISHED');
  $valStart = $evOld !== null ? (string)$evOld['start_date'] : (string)($editEvent['start_date'] ?? date('Y-m-d', strtotime('+30 days')));
  $valEnd = $evOld !== null ? (string)$evOld['end_date'] : (string)($editEvent['end_date'] ?? date('Y-m-d', strtotime('+31 days')));
  $valMode = $evOld !== null ? (string)$evOld['sponsorship_mode'] : (string)($editEvent['sponsorship_mode'] ?? 'AGGREGATE');
  $valFund = $evOld !== null ? (string)$evOld['funding_target'] : (string)(int)($editEvent['funding_target'] ?? 25000000);
  $valAtt = $evOld !== null ? (string)$evOld['estimated_attendees'] : (string)(int)($editEvent['estimated_attendees'] ?? 500);
  $valSdg = $evOld !== null ? (string)$evOld['sdg_goal'] : (string)($editEvent['sdg_goal'] ?? SDG_GOALS[0]);
  $valType = $evOld !== null ? (string)$evOld['sponsorship_type'] : (string)($editEvent['sponsorship_type'] ?? '');
  $valCrit = $evOld !== null ? (string)$evOld['event_criteria'] : (string)($editEvent['event_criteria'] ?? '');
  $valBen = $evOld !== null ? (string)$evOld['benefits'] : (string)($editEvent['benefits'] ?? '');
  $valReq = $evOld !== null ? (string)$evOld['requirements'] : (string)($editEvent['requirements'] ?? '');
  $valPic = $evOld !== null ? (string)$evOld['pic_name'] : (string)($editEvent['pic_name'] ?? ($user['profile']['pic_name'] ?? ''));
  $valPicC = $evOld !== null ? (string)$evOld['pic_contact'] : (string)($editEvent['pic_contact'] ?? ($user['profile']['pic_contact'] ?? ''));
  $valShowPic = $evOld !== null ? ((int)$evOld['show_contact'] === 1) : !empty($editEvent['show_contact']);
  $valRemoveCover = $evOld !== null ? ((int)$evOld['remove_cover'] === 1) : false;
  $valCats = $evOld !== null ? $evOld['categories'] : $editCats;
  $valAuds = $evOld !== null ? $evOld['audiences'] : $editAuds;

  $coverUrl = $valRemoveCover ? null : event_cover_upload_url($editEvent['cover_ref'] ?? null);
?>
  <a href="eo.php?tab=events" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Event Saya</a>
  <div class="page-head">
    <div>
      <h1><?= $editEvent ? 'Edit Event' : 'Buat Event' ?></h1>
      <p><?= $editEvent ? e($editEvent['name']) : 'Isi detail Event supaya Company bisa menilai kecocokannya.' ?></p>
    </div>
  </div>

  <?php if ($oversizeErr !== ''): ?>
    <div class="alert-banner alert-danger mb-16" role="alert"><?= icon('alert', 20) ?><span><?= e($oversizeErr) ?></span></div>
  <?php endif; ?>

  <div class="layout-aside">
    <form method="post" action="<?= e($formAction) ?>" class="card" id="eventForm" data-draft-form="eventForm"<?= $evOld !== null ? ' data-has-server-old="1"' : '' ?> enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <?= form_token_field('event_' . $formEventId) ?>
      <input type="hidden" name="action" value="save_event_item" />
      <input type="hidden" name="event_id" value="<?= $formEventId ?>" />

      <?php if (!empty($evErr['form'])): ?>
        <div class="alert-banner alert-danger mb-16" role="alert"><?= icon('alert', 20) ?><span><?= e($evErr['form']) ?></span></div>
      <?php endif; ?>

      <div class="form-section">
        <h2>Info Event</h2>
        <div class="form-grid">
          <div class="field span-2">
            <label for="evName">Nama Event</label>
            <input type="text" id="evName" name="name" required maxlength="150" value="<?= e($valName) ?>" placeholder="Contoh: Nusantara Tech &amp; Sustainability Expo 2027"<?= !empty($evErr['name']) ? ' aria-invalid="true" aria-describedby="evNameErr"' : '' ?> />
            <span class="field-error" id="evNameErr" role="alert"<?= empty($evErr['name']) ? ' hidden' : '' ?>><?= e($evErr['name'] ?? '') ?></span>
          </div>
          <div class="field span-2">
            <label for="evDesc">Deskripsi</label>
            <textarea id="evDesc" name="description" rows="4" required maxlength="2000" placeholder="Konsep acara, agenda utama, dan nilai untuk sponsor"<?= !empty($evErr['description']) ? ' aria-invalid="true" aria-describedby="evDescErr"' : '' ?>><?= e($valDesc) ?></textarea>
            <span class="field-error" id="evDescErr" role="alert"<?= empty($evErr['description']) ? ' hidden' : '' ?>><?= e($evErr['description'] ?? '') ?></span>
          </div>
          <div class="field span-2 cover-field" data-cover-field data-max-bytes="<?= MAX_EVENT_COVER_BYTES ?>">
            <label for="evCover">Foto Event <span class="muted">(opsional)</span></label>
            <input type="file" id="evCover" name="event_cover" class="sr-only" tabindex="-1" accept="image/jpeg,image/png,image/webp" aria-describedby="evCoverHint evCoverErr" data-cover-input<?= !empty($evErr['event_cover']) ? ' aria-invalid="true"' : '' ?> />
            <input type="hidden" name="remove_cover" value="<?= $valRemoveCover ? '1' : '0' ?>" data-cover-remove-flag />
            <div class="cover-upload">
              <div class="cover-drop<?= $coverUrl ? ' has-image' : '' ?><?= !empty($evErr['event_cover']) ? ' has-error' : '' ?>" data-cover-drop>
                <img src="<?= e($coverUrl ?? '') ?>" alt="" width="192" height="108" data-cover-preview<?= $coverUrl ? '' : ' hidden' ?> />
                <span class="cover-drop-empty" data-cover-empty<?= $coverUrl ? ' hidden' : '' ?>><?= icon('upload', 28) ?></span>
              </div>
              <div class="cover-upload-side">
                <div class="cover-upload-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-cover-pick aria-describedby="evCoverHint"><?= icon('image', 18) ?><span data-cover-pick-text><?= $coverUrl ? 'Ganti Foto' : 'Pilih Foto' ?></span></button>
                  <button type="button" class="btn btn-danger-outline btn-sm" data-cover-remove<?= $coverUrl ? '' : ' hidden' ?>><?= icon('trash', 18) ?>Hapus Foto</button>
                </div>
                <span class="hint" id="evCoverHint">JPG, PNG, atau WEBP, maks. 5 MB. Tanpa foto, Event memakai ikon kalender.</span>
                <span class="file-meta" data-cover-meta hidden></span>
                <span class="field-error" id="evCoverErr" data-cover-error role="alert"<?= empty($evErr['event_cover']) ? ' hidden' : '' ?>><?= e($evErr['event_cover'] ?? '') ?></span>
              </div>
            </div>
          </div>
          <div class="field">
            <label for="evCity">Kota</label>
            <input type="text" id="evCity" name="location" list="cityEvList" required maxlength="100" value="<?= e($valLoc) ?>"<?= !empty($evErr['location']) ? ' aria-invalid="true" aria-describedby="evCityErr"' : '' ?> />
            <datalist id="cityEvList"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
            <span class="field-error" id="evCityErr" role="alert"<?= empty($evErr['location']) ? ' hidden' : '' ?>><?= e($evErr['location'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evStatus">Status</label>
            <select id="evStatus" name="event_status"<?= !empty($evErr['event_status']) ? ' aria-invalid="true" aria-describedby="evStatusErr"' : '' ?>>
              <option value="PUBLISHED" <?= ($valStatus === 'PUBLISHED') ? 'selected' : '' ?>>Dipublikasikan</option>
              <option value="DRAFT" <?= ($valStatus === 'DRAFT') ? 'selected' : '' ?>>Draf</option>
              <option value="CLOSED" <?= ($valStatus === 'CLOSED') ? 'selected' : '' ?>>Selesai</option>
            </select>
            <span class="field-error" id="evStatusErr" role="alert"<?= empty($evErr['event_status']) ? ' hidden' : '' ?>><?= e($evErr['event_status'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evStart">Tanggal mulai</label>
            <input type="date" id="evStart" name="start_date" required value="<?= e($valStart) ?>"<?= !empty($evErr['start_date']) ? ' aria-invalid="true" aria-describedby="evStartErr"' : '' ?> />
            <span class="field-error" id="evStartErr" role="alert"<?= empty($evErr['start_date']) ? ' hidden' : '' ?>><?= e($evErr['start_date'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evEnd">Tanggal selesai</label>
            <input type="date" id="evEnd" name="end_date" required value="<?= e($valEnd) ?>"<?= !empty($evErr['end_date']) ? ' aria-invalid="true" aria-describedby="evEndErr"' : '' ?> />
            <span class="field-error" id="evEndErr" role="alert"<?= empty($evErr['end_date']) ? ' hidden' : '' ?>><?= e($evErr['end_date'] ?? '') ?></span>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Sponsorship</h2>
        <div class="form-grid">
          <div class="field">
            <label for="evMode">Mode</label>
            <select id="evMode" name="sponsorship_mode"<?= !empty($evErr['sponsorship_mode']) ? ' aria-invalid="true" aria-describedby="evModeErr"' : '' ?>>
              <option value="AGGREGATE" <?= ($valMode === 'AGGREGATE') ? 'selected' : '' ?>>Beberapa sponsor</option>
              <option value="SINGLE" <?= ($valMode === 'SINGLE') ? 'selected' : '' ?>>Satu sponsor utama</option>
            </select>
            <span class="field-error" id="evModeErr" role="alert"<?= empty($evErr['sponsorship_mode']) ? ' hidden' : '' ?>><?= e($evErr['sponsorship_mode'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evFund">Target dana (IDR)</label>
            <input type="number" id="evFund" name="funding_target" min="0" step="500000" inputmode="numeric" required value="<?= e($valFund) ?>"<?= !empty($evErr['funding_target']) ? ' aria-invalid="true" aria-describedby="evFundErr"' : '' ?> />
            <span class="field-error" id="evFundErr" role="alert"<?= empty($evErr['funding_target']) ? ' hidden' : '' ?>><?= e($evErr['funding_target'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evAtt">Perkiraan peserta</label>
            <input type="number" id="evAtt" name="estimated_attendees" min="0" inputmode="numeric" required value="<?= e($valAtt) ?>"<?= !empty($evErr['estimated_attendees']) ? ' aria-invalid="true" aria-describedby="evAttErr"' : '' ?> />
            <span class="field-error" id="evAttErr" role="alert"<?= empty($evErr['estimated_attendees']) ? ' hidden' : '' ?>><?= e($evErr['estimated_attendees'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evSdg">Fokus SDG</label>
            <select id="evSdg" name="sdg_goal"<?= !empty($evErr['sdg_goal']) ? ' aria-invalid="true" aria-describedby="evSdgErr"' : '' ?>>
              <?php foreach (SDG_GOALS as $sg): ?>
                <option value="<?= e($sg) ?>" <?= ($valSdg === $sg) ? 'selected' : '' ?>><?= e($sg) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="field-error" id="evSdgErr" role="alert"<?= empty($evErr['sdg_goal']) ? ' hidden' : '' ?>><?= e($evErr['sdg_goal'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evType">Bentuk sponsorship</label>
            <input type="text" id="evType" name="sponsorship_type" maxlength="255" value="<?= e($valType) ?>" placeholder="Dana tunai, booth, produk"<?= !empty($evErr['sponsorship_type']) ? ' aria-invalid="true" aria-describedby="evTypeErr"' : '' ?> />
            <span class="field-error" id="evTypeErr" role="alert"<?= empty($evErr['sponsorship_type']) ? ' hidden' : '' ?>><?= e($evErr['sponsorship_type'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evCrit">Brand yang dicari</label>
            <input type="text" id="evCrit" name="event_criteria" maxlength="2000" value="<?= e($valCrit) ?>" placeholder="Teknologi, FMCG, sustainability"<?= !empty($evErr['event_criteria']) ? ' aria-invalid="true" aria-describedby="evCritErr"' : '' ?> />
            <span class="field-error" id="evCritErr" role="alert"<?= empty($evErr['event_criteria']) ? ' hidden' : '' ?>><?= e($evErr['event_criteria'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evBen">Benefit untuk sponsor</label>
            <textarea id="evBen" name="benefits" rows="3" maxlength="2000" placeholder="Logo di panggung, booth 3x3 m, data peserta opt-in"<?= !empty($evErr['benefits']) ? ' aria-invalid="true" aria-describedby="evBenErr"' : '' ?>><?= e($valBen) ?></textarea>
            <span class="field-error" id="evBenErr" role="alert"<?= empty($evErr['benefits']) ? ' hidden' : '' ?>><?= e($evErr['benefits'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evReq">Syarat untuk sponsor</label>
            <textarea id="evReq" name="requirements" rows="3" maxlength="2000" placeholder="Logo vektor H-14, konfirmasi paket"<?= !empty($evErr['requirements']) ? ' aria-invalid="true" aria-describedby="evReqErr"' : '' ?>><?= e($valReq) ?></textarea>
            <span class="field-error" id="evReqErr" role="alert"<?= empty($evErr['requirements']) ? ' hidden' : '' ?>><?= e($evErr['requirements'] ?? '') ?></span>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Kategori dan audiens</h2>
        <fieldset class="field" id="evCatGroup" style="border:0;padding:0;margin:0 0 16px" aria-labelledby="lblCat">
          <span class="label" id="lblCat" style="font-size:15px;font-weight:500">Kategori Event, pilih minimal 1</span>
          <div class="chip-check-grid mt-8">
            <?php foreach ($categories as $cat): $cid = (int)$cat['category_id']; ?>
              <label class="chip-check"><input type="checkbox" name="categories[]" value="<?= $cid ?>" data-min-group="evCat" <?= in_array($cid, $valCats, true) ? 'checked' : '' ?> /><span><?= e($cat['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
          <span class="field-error mt-8" id="errEvCat" role="alert"<?= empty($evErr['categories']) ? ' hidden' : '' ?>><?= e($evErr['categories'] ?? '') ?></span>
        </fieldset>
        <fieldset class="field" id="evAudGroup" style="border:0;padding:0;margin:0" aria-labelledby="lblAud">
          <span class="label" id="lblAud" style="font-size:15px;font-weight:500">Target audiens, pilih minimal 1</span>
          <div class="chip-check-grid mt-8">
            <?php foreach ($audiences as $aud): $aid = (int)$aud['audience_id']; ?>
              <label class="chip-check"><input type="checkbox" name="audiences[]" value="<?= $aid ?>" data-min-group="evAud" <?= in_array($aid, $valAuds, true) ? 'checked' : '' ?> /><span><?= e($aud['name']) ?></span></label>
            <?php endforeach; ?>
          </div>
          <span class="field-error mt-8" id="errEvAud" role="alert"<?= empty($evErr['audiences']) ? ' hidden' : '' ?>><?= e($evErr['audiences'] ?? '') ?></span>
        </fieldset>
      </div>

      <div class="form-section">
        <h2>PIC Event <span class="muted" style="font-weight:400;font-size:16px">(opsional)</span></h2>
        <div class="form-grid">
          <div class="field">
            <label for="evPic">Nama PIC</label>
            <input type="text" id="evPic" name="pic_name" maxlength="150" value="<?= e($valPic) ?>"<?= !empty($evErr['pic_name']) ? ' aria-invalid="true" aria-describedby="evPicErr"' : '' ?> />
            <span class="field-error" id="evPicErr" role="alert"<?= empty($evErr['pic_name']) ? ' hidden' : '' ?>><?= e($evErr['pic_name'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="evPicC">Kontak PIC</label>
            <input type="text" id="evPicC" name="pic_contact" maxlength="150" value="<?= e($valPicC) ?>"<?= !empty($evErr['pic_contact']) ? ' aria-invalid="true" aria-describedby="evPicCErr"' : '' ?> />
            <span class="field-error" id="evPicCErr" role="alert"<?= empty($evErr['pic_contact']) ? ' hidden' : '' ?>><?= e($evErr['pic_contact'] ?? '') ?></span>
          </div>
        </div>
        <label class="checkbox-inline mt-8">
          <input type="checkbox" name="show_contact" value="1" <?= $valShowPic ? 'checked' : '' ?> />
          <span>Tampilkan PIC di halaman Event</span>
        </label>
      </div>

      <div class="form-actions">
        <a href="eo.php?tab=events" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan..."><?= $editEvent ? 'Simpan Perubahan' : 'Publikasikan Event' ?></button>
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
      <p><?= count($myEvents) ?> Event. Event dengan proposal atau diskusi tidak bisa dihapus.</p>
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
      <?php foreach ($myEvents as $ev): $hasLocked = ((int)$ev['prop_count'] > 0 || (int)$ev['conv_count'] > 0); ?>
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
            <?php if (!$hasLocked): ?>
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
