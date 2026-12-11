<?php
/**
 * Company Discover Events View (T1 + T3 Event Detail + Private Save + I'm Interested T4)
 */
$uid = (int)$user['user_id'];
$q = trim((string)($_GET['q'] ?? ''));
$city = trim((string)($_GET['city'] ?? ''));
$categoryId = (int)($_GET['category_id'] ?? 0);
$audienceId = (int)($_GET['audience_id'] ?? 0);
$sdgFilter = trim((string)($_GET['sdg_goal'] ?? ''));
$detailId = (int)($_GET['event_id'] ?? 0);

$categories = db_fetch_all('SELECT category_id, name FROM event_category WHERE is_active = 1 ORDER BY name');
$audiences = db_fetch_all('SELECT audience_id, name FROM target_audience WHERE is_active = 1 ORDER BY name');

$savedIds = array_map('intval', array_column(
    db_fetch_all('SELECT event_id FROM saved_event WHERE company_id = ?', 'i', [$uid]),
    'event_id'
));

$where = ['v.event_status = "PUBLISHED"', 'v.eo_verification_status = "VERIFIED"'];
$types = '';
$params = [];

if ($q !== '') {
    $where[] = '(v.name LIKE ? OR v.description LIKE ? OR v.eo_name LIKE ?)';
    $types .= 'sss';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($city !== '') {
    $where[] = 'v.location LIKE ?';
    $types .= 's';
    $params[] = '%' . $city . '%';
}
if ($categoryId > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM event_event_category eec2 WHERE eec2.event_id = v.event_id AND eec2.category_id = ?)';
    $types .= 'i';
    $params[] = $categoryId;
}
if ($audienceId > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM event_target_audience eta2 WHERE eta2.event_id = v.event_id AND eta2.audience_id = ?)';
    $types .= 'i';
    $params[] = $audienceId;
}
if ($sdgFilter !== '') {
    $where[] = 'v.sdg_goal = ?';
    $types .= 's';
    $params[] = $sdgFilter;
}

$events = db_fetch_all(
    'SELECT v.*,
            GROUP_CONCAT(DISTINCT ec.name SEPARATOR ", ") AS cat_names,
            GROUP_CONCAT(DISTINCT ta.name SEPARATOR ", ") AS aud_names
     FROM v_event_discovery v
     LEFT JOIN event_event_category eec ON eec.event_id = v.event_id
     LEFT JOIN event_category ec ON ec.category_id = eec.category_id
     LEFT JOIN event_target_audience eta ON eta.event_id = v.event_id
     LEFT JOIN target_audience ta ON ta.audience_id = eta.audience_id
     WHERE ' . implode(' AND ', $where) . '
     GROUP BY v.event_id
     ORDER BY v.start_date ASC',
    $types,
    $params
);

$detailEvent = null;
$eoPublic = null;
$existingInterestConv = null;
if ($detailId > 0) {
    $detailEvent = db_fetch_one(
        'SELECT v.*,
                GROUP_CONCAT(DISTINCT ec.name SEPARATOR ", ") AS cat_names,
                GROUP_CONCAT(DISTINCT ta.name SEPARATOR ", ") AS aud_names
         FROM v_event_discovery v
         LEFT JOIN event_event_category eec ON eec.event_id = v.event_id
         LEFT JOIN event_category ec ON ec.category_id = eec.category_id
         LEFT JOIN event_target_audience eta ON eta.event_id = v.event_id
         LEFT JOIN target_audience ta ON ta.audience_id = eta.audience_id
         WHERE v.event_id = ? AND v.event_status = "PUBLISHED"
         GROUP BY v.event_id',
        'i',
        [$detailId]
    );
    if ($detailEvent) {
        $eoPublic = db_fetch_one('SELECT * FROM v_eo_public_profile WHERE eo_id = ?', 'i', [(int)$detailEvent['eo_id']]);
        $existingInterestConv = db_fetch_one(
            'SELECT conversation_id FROM conversation WHERE event_id = ? AND company_id = ? AND source = "INTEREST" AND state = "OPEN" LIMIT 1',
            'ii',
            [$detailId, $uid]
        );
    }
}
?>

<div class="page-head">
  <div>
    <h1>Cari Event Sponsorship</h1>
    <p class="muted small mb-0">Filter event berdasarkan kota, kategori, target audiens, dan fokus SDG, lalu simpan secara privat atau klik <em>I'm Interested</em>.</p>
  </div>
</div>

<?php if ($detailEvent):
  $isSaved = in_array((int)$detailEvent['event_id'], $savedIds, true);
  $defaultTemplate = "Halo tim " . $detailEvent['eo_name'] . "! Kami dari " . $user['name'] . " tertarik dengan event \"" . $detailEvent['name'] . "\" pada " . format_date_id($detailEvent['start_date']) . " di " . $detailEvent['location'] . ". Boleh kami berdiskusi mengenai paket sponsorship dan manfaat kolaborasinya?";
?>
  <div class="card mb-24">
    <div class="space-between wrap gap-12 mb-12">
      <a href="company.php?tab=discover" class="btn btn-outline btn-sm">&larr; Kembali ke Direktori Event</a>
      <button type="button" class="btn btn-outline btn-sm"
              onclick="toggleSaveAjax(this, 'toggle_save_event', 'event_id', <?= (int)$detailEvent['event_id'] ?>)">
        <?= $isSaved ? '&#9733; Event Tersimpan (Privat)' : '&#9734; Simpan Event' ?>
      </button>
    </div>

    <div class="split-2">
      <div>
        <div class="row gap-8 wrap">
          <span class="pill pill-info pill-xs"><?= e($detailEvent['sponsorship_mode']) ?> MODE</span>
          <span class="pill pill-sdg pill-xs"><?= e($detailEvent['sdg_goal']) ?></span>
        </div>
        <h2 class="mt-8 mb-0"><?= e($detailEvent['name']) ?></h2>
        <div class="small muted mt-4">
          Diselenggarakan oleh <strong><?= e($detailEvent['eo_name']) ?></strong> (<?= e($detailEvent['organization_type']) ?>)
          &middot; <?= e($detailEvent['location']) ?>
          &middot; <?= format_date_id($detailEvent['start_date']) ?> s.d. <?= format_date_id($detailEvent['end_date']) ?>
        </div>

        <p class="mt-14"><?= nl2br(e($detailEvent['description'])) ?></p>

        <div class="stack gap-8 small">
          <div><strong>Target Pendanaan:</strong> <span class="mono"><?= format_rupiah($detailEvent['funding_target']) ?></span> &middot; <strong>Estimasi Peserta:</strong> <?= number_format((int)$detailEvent['estimated_attendees'], 0, ',', '.') ?> orang</div>
          <div><strong>Kategori:</strong> <?= e($detailEvent['cat_names'] ?: '-') ?></div>
          <div><strong>Target Audiens:</strong> <?= e($detailEvent['aud_names'] ?: '-') ?></div>
          <?php if (!empty($detailEvent['sponsorship_type'])): ?>
            <div><strong>Bentuk Sponsorship:</strong> <?= e($detailEvent['sponsorship_type']) ?></div>
          <?php endif; ?>
          <?php if (!empty($detailEvent['benefits'])): ?>
            <div><strong>Benefit Sponsor:</strong> <?= nl2br(e($detailEvent['benefits'])) ?></div>
          <?php endif; ?>
          <?php if (!empty($detailEvent['requirements'])): ?>
            <div><strong>Syarat &amp; Dokumen:</strong> <?= nl2br(e($detailEvent['requirements'])) ?></div>
          <?php endif; ?>
          <div>
            <strong>Kontak PIC Event:</strong>
            <?php if (!empty($detailEvent['pic_name']) || !empty($detailEvent['pic_contact'])): ?>
              <?= e($detailEvent['pic_name']) ?> (<?= e($detailEvent['pic_contact']) ?>)
            <?php else: ?>
              <span class="muted">Privasi terjaga (hubungi lewat I'm Interested)</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="stack">
        <?php if ($eoPublic): ?>
          <div class="card card-soft">
            <div class="small muted strong mb-8">PROFIL PENYELENGGARA (EO)</div>
            <div class="row gap-12 align-center">
              <div class="avatar avatar-<?= e($eoPublic['avatar_color'] ?: 'blue') ?>"><?= e(initials($eoPublic['name'])) ?></div>
              <div>
                <strong><?= e($eoPublic['name']) ?></strong>
                <div class="small muted"><?= e($eoPublic['organization_type']) ?> &middot; <?= e($eoPublic['location']) ?></div>
              </div>
            </div>
            <p class="small muted mt-8 mb-8"><?= e($eoPublic['description']) ?></p>
            <?php if (!empty($eoPublic['website'])): ?>
              <div class="small"><strong>Website:</strong> <?= e($eoPublic['website']) ?></div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="card card-soft">
          <h3>I'm Interested &mdash; Buka Discussion Room</h3>
          <p class="small muted">Edit template pesan di bawah ini sebelum mengirim. Sistem akan membuka ruang chat terenkripsi E2EE dengan EO terkait Event ini.</p>
          <?php if (!is_verified_user($user)): ?>
            <div class="alert-banner alert-warn mb-0">Akun menunggu verifikasi Admin sebelum dapat mengirim pesan Interest.</div>
          <?php else: ?>
            <form method="post" action="company.php?tab=discover" class="stack mt-8">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="im_interested" />
              <input type="hidden" name="event_id" value="<?= (int)$detailEvent['event_id'] ?>" />
              <div class="field">
                <label>Template Pesan Ketertarikan (dapat diedit)</label>
                <textarea name="initial_message" rows="4" required><?= e($defaultTemplate) ?></textarea>
              </div>
              <button type="submit" class="btn btn-primary w-full">
                <?= $existingInterestConv ? 'Kirim &amp; Lanjutkan Discussion Room yang Ada' : 'Kirim "I\'m Interested" &amp; Buka Chat' ?>
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<form method="get" action="company.php" class="card filter-bar mb-20">
  <input type="hidden" name="tab" value="discover" />
  <div class="filter-grid">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama event atau EO..." />
    <input type="text" name="city" value="<?= e($city) ?>" placeholder="Kota (mis. Bandung)" />
    <select name="category_id">
      <option value="0">Semua Kategori</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int)$cat['category_id'] ?>" <?= $categoryId === (int)$cat['category_id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="audience_id">
      <option value="0">Semua Audiens</option>
      <?php foreach ($audiences as $aud): ?>
        <option value="<?= (int)$aud['audience_id'] ?>" <?= $audienceId === (int)$aud['audience_id'] ? 'selected' : '' ?>><?= e($aud['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="sdg_goal">
      <option value="">Semua SDG</option>
      <?php foreach (SDG_GOALS as $sg): ?>
        <option value="<?= e($sg) ?>" <?= $sdgFilter === $sg ? 'selected' : '' ?>><?= e($sg) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="company.php?tab=discover" class="btn btn-outline btn-sm">Reset</a>
  </div>
</form>

<?php if (empty($events)): ?>
  <div class="card empty-state">
    <h3>Tidak Ada Event yang Cocok</h3>
    <p class="muted small mb-0">Coba ubah filter kota, kategori, atau SDG.</p>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($events as $ev): $isSaved = in_array((int)$ev['event_id'], $savedIds, true); ?>
      <div class="card entity-card">
        <div class="space-between align-start gap-8">
          <div class="row gap-8 wrap">
            <span class="pill pill-info pill-xs"><?= e($ev['sponsorship_mode']) ?></span>
            <span class="pill pill-sdg pill-xs"><?= e(explode(':', $ev['sdg_goal'])[0]) ?></span>
          </div>
          <button type="button" class="btn-icon-pill" title="Simpan Event secara privat"
                  onclick="toggleSaveAjax(this, 'toggle_save_event', 'event_id', <?= (int)$ev['event_id'] ?>)">
            <?= $isSaved ? '&#9733;' : '&#9734;' ?>
          </button>
        </div>

        <h3 class="mt-8 mb-0"><?= e($ev['name']) ?></h3>
        <div class="small muted mt-4"><?= e($ev['eo_name']) ?> &middot; <?= e($ev['location']) ?></div>
        <div class="small muted mt-4"><?= format_date_id($ev['start_date']) ?> &middot; Target <?= format_rupiah($ev['funding_target']) ?></div>
        <p class="small muted mt-8"><?= e(mb_strimwidth($ev['description'], 0, 115, '...')) ?></p>
        <div class="small muted"><strong>Kategori:</strong> <?= e($ev['cat_names'] ?: '-') ?></div>

        <a href="company.php?tab=discover&event_id=<?= (int)$ev['event_id'] ?>" class="btn btn-primary btn-sm w-full mt-12">Lihat Detail &amp; I'm Interested</a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
