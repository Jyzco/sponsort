<?php
// View pencarian Event terpublikasi lengkap dengan filter, skor kecocokan, dan form minat.
/** @var array $user Disiapkan oleh controller */
$uid = (int)$user['user_id'];
$q = trim((string)($_GET['q'] ?? ''));
$city = trim((string)($_GET['city'] ?? ''));
$categoryId = (int)($_GET['category_id'] ?? 0);
$audienceId = (int)($_GET['audience_id'] ?? 0);
$sdgFilter = trim((string)($_GET['sdg_goal'] ?? ''));
$detailId = (int)($_GET['event_id'] ?? 0);
$eoProfileId = (int)($_GET['eo_id'] ?? 0);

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
$eoProfile = null;
$eoEvents = [];
if ($detailId === 0 && $eoProfileId > 0) {
    $eoProfile = db_fetch_one('SELECT * FROM v_eo_public_profile WHERE eo_id = ? AND verification_status = "VERIFIED"', 'i', [$eoProfileId]);
    if ($eoProfile) {
        $eoEvents = db_fetch_all('SELECT event_id, name, start_date, location, funding_target, cover_ref FROM v_event_discovery WHERE eo_id = ? AND event_status = "PUBLISHED" ORDER BY start_date ASC', 'i', [$eoProfileId]);
    }
}
$catCounts = [];
foreach (db_fetch_all(
    'SELECT eec.category_id, COUNT(DISTINCT v.event_id) AS n
     FROM v_event_discovery v JOIN event_event_category eec ON eec.event_id = v.event_id
     WHERE v.event_status = "PUBLISHED" AND v.eo_verification_status = "VERIFIED"
     GROUP BY eec.category_id'
) as $r) {
    $catCounts[(int)$r['category_id']] = (int)$r['n'];
}
$allCount = (int)(db_fetch_one('SELECT COUNT(*) AS n FROM v_event_discovery v WHERE v.event_status = "PUBLISHED" AND v.eo_verification_status = "VERIFIED"')['n'] ?? 0);
$hasFilter = $q !== '' || $city !== '' || $categoryId > 0 || $audienceId > 0 || $sdgFilter !== '';
$keepParams = fn(array $over) => 'company.php?' . http_build_query(array_filter(array_merge(['tab' => 'discover', 'q' => $q, 'city' => $city, 'category_id' => $categoryId ?: null, 'audience_id' => $audienceId ?: null, 'sdg_goal' => $sdgFilter], $over), fn($v) => $v !== null && $v !== '' && $v !== 0));
?>

<?php if ($detailEvent):
  $isSaved = in_array((int)$detailEvent['event_id'], $savedIds, true);
  $eid = (int)$detailEvent['event_id'];
  $defaultTemplate = "Halo tim " . $detailEvent['eo_name'] . "! Kami dari " . $user['name'] . " tertarik dengan Event \"" . $detailEvent['name'] . "\" pada " . format_date_id($detailEvent['start_date']) . " di " . $detailEvent['location'] . ". Boleh kami berdiskusi soal paket sponsorship dan manfaat kolaborasinya?";
?>
  <a href="company.php?tab=discover" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Cari Event</a>
  <div class="page-head">
    <div>
      <h1><?= e($detailEvent['name']) ?></h1>
      <p><?= e($detailEvent['eo_name']) ?> · <?= e($detailEvent['location']) ?> · <?= e(format_date_id($detailEvent['start_date'])) ?>–<?= e(format_date_id($detailEvent['end_date'])) ?></p>
    </div>
  </div>

  <?php $cover = event_photo_url($detailEvent); if ($cover): ?>
    <img class="event-cover" src="<?= e($cover) ?>" alt="Suasana <?= e($detailEvent['name']) ?>" width="1200" height="400" decoding="async">
  <?php endif; ?>
  <div class="layout-aside detail-layout">
    <section class="card detail-main" aria-labelledby="judulInfo">
      <h2 id="judulInfo">Informasi Event</h2>
      <p><?= nl2br(e($detailEvent['description'])) ?></p>
      <dl class="info-list cols-2 mt-16">
        <div><dt>Target dana</dt><dd class="num"><?= format_rupiah($detailEvent['funding_target']) ?></dd></div>
        <div><dt>Perkiraan peserta</dt><dd class="num"><?= number_format((int)$detailEvent['estimated_attendees'], 0, ',', '.') ?> orang</dd></div>
        <div><dt>Mode sponsorship</dt><dd><?= $detailEvent['sponsorship_mode'] === 'SINGLE' ? 'Satu sponsor utama' : 'Beberapa sponsor' ?></dd></div>
        <div><dt>Fokus SDG</dt><dd><?= e($detailEvent['sdg_goal']) ?></dd></div>
        <?php if (!empty($detailEvent['sponsorship_type'])): ?><div><dt>Bentuk sponsorship</dt><dd><?= e($detailEvent['sponsorship_type']) ?></dd></div><?php endif; ?>
        <div><dt>PIC Event</dt><dd><?= (!empty($detailEvent['pic_name']) || !empty($detailEvent['pic_contact'])) ? e(trim($detailEvent['pic_name'] . ' · ' . $detailEvent['pic_contact'], ' ·')) : 'Hubungi lewat I\'m Interested' ?></dd></div>
      </dl>
      <?php if (!empty($detailEvent['cat_names'])): ?>
        <div class="form-section"><h3 style="font-size:16px;font-weight:500">Kategori</h3><div class="tag-list"><?php foreach (explode(', ', $detailEvent['cat_names']) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?></div></div>
      <?php endif; ?>
      <?php if (!empty($detailEvent['aud_names'])): ?>
        <div class="form-section"><h3 style="font-size:16px;font-weight:500">Target audiens</h3><div class="tag-list"><?php foreach (explode(', ', $detailEvent['aud_names']) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?></div></div>
      <?php endif; ?>
      <?php if (!empty($detailEvent['benefits'])): ?>
        <div class="form-section"><h3 style="font-size:16px;font-weight:500">Benefit untuk sponsor</h3><p class="mb-0"><?= nl2br(e($detailEvent['benefits'])) ?></p></div>
      <?php endif; ?>
      <?php if (!empty($detailEvent['requirements'])): ?>
        <div class="form-section"><h3 style="font-size:16px;font-weight:500">Syarat</h3><p class="mb-0"><?= nl2br(e($detailEvent['requirements'])) ?></p></div>
      <?php endif; ?>
    </section>

    <aside class="stack detail-side" style="gap:20px">
      <section class="focus-card" aria-labelledby="judulMinat">
        <h2 id="judulMinat">Tertarik dengan Event ini?</h2>
        <?php
        $formState = $formState ?? [];
        $intOld = $formState['interest_old'] ?? null;
        $intErr = $formState['interest_errors'] ?? [];
        $valIntMsg = $intOld !== null ? (string)$intOld['initial_message'] : $defaultTemplate;
        ?>
        <?php if (!is_verified_user($user)): ?>
          <p>Akun kamu menunggu verifikasi Admin sebelum bisa mengirim I'm Interested.</p>
        <?php else: ?>
          <p><?= $existingInterestConv ? 'Kamu sudah punya diskusi untuk Event ini. Pesan baru akan masuk ke sana.' : 'Kirim pesan pembuka. Diskusi terenkripsi dengan EO akan dibuka.' ?></p>
          <form method="post" action="company.php?tab=discover&amp;event_id=<?= $eid ?>" class="stack" style="gap:12px" id="interestForm" data-draft-form="interestForm"<?= $intOld !== null ? ' data-has-server-old="1"' : '' ?> novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="im_interested" />
            <input type="hidden" name="event_id" value="<?= $eid ?>" />
            <label for="interestMsg" class="sr-only">Pesan pembuka</label>
            <textarea id="interestMsg" name="initial_message" rows="5" required maxlength="4000"<?= !empty($intErr['initial_message']) ? ' aria-invalid="true" aria-describedby="interestMsgErr"' : '' ?>><?= e($valIntMsg) ?></textarea>
            <span class="field-error" id="interestMsgErr" role="alert"<?= empty($intErr['initial_message']) ? ' hidden' : '' ?>><?= e($intErr['initial_message'] ?? '') ?></span>
            <button type="submit" class="btn btn-on-blue w-full" data-loading-text="Mengirim...">I'm Interested</button>
          </form>
        <?php endif; ?>
        <button type="button" class="btn btn-ghost-light w-full" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
                onclick="toggleSaveAjax(this, 'toggle_save_event', 'event_id', <?= $eid ?>)">
          <?= icon('bookmark', 20) ?><span data-save-label><?= $isSaved ? 'Tersimpan' : 'Simpan' ?></span>
        </button>
      </section>

      <?php if ($eoPublic): ?>
        <section class="card" aria-labelledby="judulEO">
          <h2 id="judulEO">Penyelenggara</h2>
          <div class="list-row" style="padding:0 0 12px;border:0">
            <?= entity_avatar($eoPublic['name'], $eoPublic['logo_ref'] ?? null, 'md') ?>
            <div class="list-row-main"><b><?= e($eoPublic['name']) ?></b><span><?= e($eoPublic['organization_type']) ?> · <?= e($eoPublic['location']) ?></span></div>
          </div>
          <p class="muted" style="font-size:15px"><?= e(mb_strimwidth((string)$eoPublic['description'], 0, 200, '…')) ?></p>
          <a href="company.php?tab=discover&amp;eo_id=<?= (int)$eoPublic['eo_id'] ?>" class="btn btn-light w-full">Lihat Profil EO</a>
        </section>
      <?php endif; ?>
    </aside>
  </div>

<?php elseif ($eoProfile): ?>
  <a href="company.php?tab=discover" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Cari Event</a>
  <?php $cover = entity_photo_url($eoProfile['name']); ?>
  <section class="profile-hero<?= $cover ? ' has-cover' : '' ?>" aria-labelledby="judulEOProfil">
    <?php if ($cover): ?><img class="cover-img" src="<?= e($cover) ?>" alt="" width="1440" height="480" decoding="async"><?php endif; ?>
    <div class="who">
      <?= entity_avatar($eoProfile['name'], $eoProfile['logo_ref'] ?? null, 'xl') ?>
      <div>
        <h1 id="judulEOProfil"><?= e($eoProfile['name']) ?></h1>
        <p><?= e($eoProfile['organization_type']) ?> · <?= e($eoProfile['location']) ?></p>
      </div>
    </div>
  </section>
  <div class="layout-aside">
    <section class="card" aria-labelledby="judulTentangEO">
      <h2 id="judulTentangEO">Tentang</h2>
      <p class="mb-0"><?= nl2br(e($eoProfile['description'])) ?></p>
    </section>
    <section class="card" aria-labelledby="judulKontakEO">
      <h2 id="judulKontakEO">Kontak</h2>
      <ul class="list-rows" style="list-style:none;margin:0;padding:0">
        <?php if (!empty($eoProfile['website'])): ?><li class="list-row"><?= icon('globe', 20, 'text-primary') ?><div class="list-row-main"><span>Website</span><b><a href="<?= e($eoProfile['website']) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $eoProfile['website'])) ?></a></b></div></li><?php endif; ?>
        <?php if (!empty($eoProfile['social_media'])): ?><li class="list-row"><?= icon('at', 20, 'text-primary') ?><div class="list-row-main"><span>Media sosial</span><b><?= e($eoProfile['social_media']) ?></b></div></li><?php endif; ?>
        <li class="list-row"><?= icon('user', 20, 'text-primary') ?><div class="list-row-main"><span>PIC</span><b><?= !empty($eoProfile['pic_name']) ? e($eoProfile['pic_name']) : 'Disembunyikan' ?></b><?php if (!empty($eoProfile['pic_contact'])): ?><span><?= e($eoProfile['pic_contact']) ?></span><?php endif; ?></div></li>
      </ul>
    </section>
  </div>
  <?php $gallery = entity_gallery_urls($eoProfile['name']); if ($gallery): ?>
      <section class="card" aria-labelledby="judulGaleri">
        <h2 id="judulGaleri">Kegiatan kami</h2>
        <div class="gallery">
          <?php foreach ($gallery as $gi => $gu): ?>
            <img src="<?= e($gu) ?>" alt="Kegiatan <?= e($eoProfile['name']) ?> <?= $gi + 1 ?>" width="400" height="300" loading="lazy" decoding="async">
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
  <section class="card" aria-labelledby="judulEventEO">
    <h2 id="judulEventEO">Event</h2>
    <?php if (empty($eoEvents)): ?>
      <p class="muted mb-0">Belum ada Event yang dipublikasikan.</p>
    <?php else: ?>
      <div class="list-rows">
        <?php foreach ($eoEvents as $ev): ?>
          <a class="list-row" href="company.php?tab=discover&amp;event_id=<?= (int)$ev['event_id'] ?>">
            <?= date_stack($ev['start_date']) ?>
            <?= event_thumb('', $ev) ?>
            <div class="list-row-main"><b><?= e($ev['name']) ?></b><span><?= e($ev['location']) ?> · <?= format_rupiah($ev['funding_target']) ?></span></div>
            <?= icon('chevron-right', 20, 'muted') ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

<?php else: ?>

<div class="page-head search-head">
  <h1>Cari Event</h1>
  <form method="get" action="company.php" class="search-pill" role="search">
    <input type="hidden" name="tab" value="discover" />
    <?php foreach (['city' => $city, 'category_id' => $categoryId ?: '', 'audience_id' => $audienceId ?: '', 'sdg_goal' => $sdgFilter] as $k => $v): if ($v === '' ) continue; ?>
      <input type="hidden" name="<?= $k ?>" value="<?= e((string)$v) ?>" />
    <?php endforeach; ?>
    <label for="qEvent" class="sr-only">Cari nama Event atau EO</label>
    <input type="search" id="qEvent" name="q" value="<?= e($q) ?>" placeholder="Cari Event, EO, atau kota" />
    <button type="submit" aria-label="Cari"><?= icon('search', 22) ?></button>
  </form>
</div>

<nav class="cat-pills" aria-label="Kategori Event">
  <a href="<?= e($keepParams(['category_id' => null])) ?>" class="cat-pill"<?= $categoryId === 0 ? ' aria-current="page"' : '' ?>>Semua <span><?= $allCount ?></span></a>
  <?php foreach ($categories as $cat): $cid = (int)$cat['category_id']; ?>
    <a href="<?= e($keepParams(['category_id' => $cid])) ?>" class="cat-pill"<?= $categoryId === $cid ? ' aria-current="page"' : '' ?>><?= e($cat['name']) ?> <span><?= $catCounts[$cid] ?? 0 ?></span></a>
  <?php endforeach; ?>
</nav>

<div class="layout-filter">
  <form method="get" action="company.php" class="card filter-card" aria-labelledby="judulFilter">
    <input type="hidden" name="tab" value="discover" />
    <input type="hidden" name="q" value="<?= e($q) ?>" />
    <?php if ($categoryId > 0): ?><input type="hidden" name="category_id" value="<?= $categoryId ?>" /><?php endif; ?>
    <h2 id="judulFilter">Filter</h2>
    <div class="stack">
      <div class="field">
        <label for="fCityE">Kota</label>
        <input type="text" id="fCityE" name="city" value="<?= e($city) ?>" placeholder="Contoh: Bandung" list="cityListE" />
        <datalist id="cityListE"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
      </div>
      <div class="field">
        <label for="fAud">Target audiens</label>
        <select id="fAud" name="audience_id">
          <option value="0">Semua audiens</option>
          <?php foreach ($audiences as $aud): ?>
            <option value="<?= (int)$aud['audience_id'] ?>" <?= $audienceId === (int)$aud['audience_id'] ? 'selected' : '' ?>><?= e($aud['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="fSdg">Fokus SDG</label>
        <select id="fSdg" name="sdg_goal">
          <option value="">Semua SDG</option>
          <?php foreach (SDG_GOALS as $sg): ?>
            <option value="<?= e($sg) ?>" <?= $sdgFilter === $sg ? 'selected' : '' ?>><?= e($sg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary w-full">Terapkan Filter</button>
      <?php if ($hasFilter): ?><a href="company.php?tab=discover" class="btn btn-ghost w-full text-danger">Hapus Filter</a><?php endif; ?>
    </div>
  </form>

  <section aria-labelledby="judulHasilE">
    <h2 id="judulHasilE" class="sr-only">Hasil pencarian</h2>
    <p class="muted mb-12" aria-live="polite"><?= count($events) ?> Event ditemukan</p>
    <?php if (empty($events)): ?>
      <div class="card empty-state">
        <span class="empty-icon"><?= icon('search', 86) ?></span>
        <h3>Tidak ada hasil</h3>
        <p>Coba kata kunci lain atau hapus filter.</p>
        <a href="company.php?tab=discover" class="btn btn-danger btn-empty">Hapus Filter</a>
      </div>
    <?php else: ?>
      <div class="result-list">
        <?php foreach ($events as $ev): $isSaved = in_array((int)$ev['event_id'], $savedIds, true); ?>
          <article class="result-row is-event">
            <div class="result-who">
              <?= date_stack($ev['start_date']) ?>
              <?= event_thumb('lg', $ev) ?>
              <div class="list-row-main">
                <h3><a href="company.php?tab=discover&amp;event_id=<?= (int)$ev['event_id'] ?>" style="color:inherit"><?= e($ev['name']) ?></a></h3>
                <p><?= e($ev['eo_name']) ?> · <?= e($ev['location']) ?></p>
              </div>
            </div>
            <div class="result-meta"><b><?= format_rupiah($ev['funding_target']) ?></b><?= number_format((int)$ev['estimated_attendees'], 0, ',', '.') ?> peserta</div>
            <div class="result-meta"><b>Kategori</b><?= e(mb_strimwidth($ev['cat_names'] ?: '-', 0, 60, '…')) ?></div>
            <div class="result-actions">
              <button type="button" class="btn-icon-pill" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" aria-label="<?= $isSaved ? 'Hapus dari tersimpan' : 'Simpan' ?> <?= e($ev['name']) ?>"
                      onclick="toggleSaveAjax(this, 'toggle_save_event', 'event_id', <?= (int)$ev['event_id'] ?>)"><?= icon('bookmark', 20) ?></button>
              <a href="company.php?tab=discover&amp;event_id=<?= (int)$ev['event_id'] ?>" class="btn btn-primary btn-sm">Lihat Event</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php endif; ?>
