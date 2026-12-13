<?php
// View pencarian Company terverifikasi lengkap dengan filter dan modal kirim proposal.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];
$q = trim((string)($_GET['q'] ?? ''));
$industryId = (int)($_GET['industry_id'] ?? 0);
$city = trim((string)($_GET['city'] ?? ''));
$interestId = (int)($_GET['interest_id'] ?? 0);
$detailId = (int)($_GET['company_id'] ?? 0);

$industries = db_fetch_all('SELECT industry_id, name FROM industry WHERE is_active = 1 ORDER BY name');
$interests = db_fetch_all('SELECT interest_id, name FROM sponsorship_interest WHERE is_active = 1 ORDER BY name');

$savedIds = array_map('intval', array_column(
  db_fetch_all('SELECT company_id FROM saved_company WHERE eo_id = ?', 'i', [$uid]),
  'company_id'
));

$myPublishedEvents = db_fetch_all(
  'SELECT event_id, name, location, funding_target FROM event WHERE eo_id = ? AND event_status = "PUBLISHED" ORDER BY start_date ASC',
  'i',
  [$uid]
);

// Susun filter pencarian Company pada view v_company_discovery.
$where = ['v.verification_status = "VERIFIED"'];
$types = '';
$params = [];

if ($q !== '') {
  $where[] = '(v.name LIKE ? OR v.description LIKE ?)';
  $types .= 'ss';
  $like = '%' . $q . '%';
  $params[] = $like;
  $params[] = $like;
}
if ($industryId > 0) {
  $where[] = 'v.industry_id = ?';
  $types .= 'i';
  $params[] = $industryId;
}
if ($city !== '') {
  $where[] = 'v.location LIKE ?';
  $types .= 's';
  $params[] = '%' . $city . '%';
}
if ($interestId > 0) {
  $where[] = 'EXISTS (SELECT 1 FROM company_interest ci2 WHERE ci2.company_id = v.company_id AND ci2.interest_id = ?)';
  $types .= 'i';
  $params[] = $interestId;
}

$sql = 'SELECT v.*,
               GROUP_CONCAT(DISTINCT si.name SEPARATOR ", ") AS interest_names,
               GROUP_CONCAT(DISTINCT so.name SEPARATOR ", ") AS objective_names
        FROM v_company_discovery v
        LEFT JOIN company_interest ci ON ci.company_id = v.company_id
        LEFT JOIN sponsorship_interest si ON si.interest_id = ci.interest_id
        LEFT JOIN company_objective co ON co.company_id = v.company_id
        LEFT JOIN sponsorship_objective so ON so.objective_id = co.objective_id
        WHERE ' . implode(' AND ', $where) . '
        GROUP BY v.company_id
        ORDER BY v.name ASC';

$companies = db_fetch_all($sql, $types, $params);

$detailCompany = null;
$detailPartners = [];
if ($detailId > 0) {
  $detailCompany = db_fetch_one(
    'SELECT v.*,
                GROUP_CONCAT(DISTINCT si.name SEPARATOR ", ") AS interest_names,
                GROUP_CONCAT(DISTINCT so.name SEPARATOR ", ") AS objective_names
         FROM v_company_discovery v
         LEFT JOIN company_interest ci ON ci.company_id = v.company_id
         LEFT JOIN sponsorship_interest si ON si.interest_id = ci.interest_id
         LEFT JOIN company_objective co ON co.company_id = v.company_id
         LEFT JOIN sponsorship_objective so ON so.objective_id = co.objective_id
         WHERE v.company_id = ? AND v.verification_status = "VERIFIED"
         GROUP BY v.company_id',
    'i',
    [$detailId]
  );
  if ($detailCompany) {
    $detailPartners = db_fetch_all('SELECT * FROM v_company_partner_kami WHERE company_id = ?', 'i', [$detailId]);
  }
}
?>

<?php if ($detailCompany):
  $isSaved = in_array((int)$detailCompany['company_id'], $savedIds, true);
  $cid = (int)$detailCompany['company_id'];
?>
  <a href="eo.php?tab=discover" class="back-link"><?= icon('arrow-left', 20) ?>Kembali ke Cari Company</a>

  <?php $cover = entity_photo_url($detailCompany['name']); ?>
  <section class="profile-hero<?= $cover ? ' has-cover' : '' ?>" aria-labelledby="judulCompany">
    <?php if ($cover): ?><img class="cover-img" src="<?= e($cover) ?>" alt="" width="1440" height="480" decoding="async"><?php endif; ?>
    <div class="who">
      <?= entity_avatar($detailCompany['name'], $detailCompany['logo_ref'] ?? null, 'xl') ?>
      <div>
        <h1 id="judulCompany"><?= e($detailCompany['name']) ?></h1>
        <p><?= e($detailCompany['industry']) ?> · <?= e($detailCompany['location']) ?></p>
      </div>
    </div>
    <div class="row gap-12 wrap">
      <button type="button" class="btn btn-ghost-light" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
        onclick="toggleSaveAjax(this, 'toggle_save_company', 'company_id', <?= $cid ?>)">
        <?= icon('bookmark', 20) ?><span data-save-label><?= $isSaved ? 'Tersimpan' : 'Simpan' ?></span>
      </button>
      <a href="#kirimProposal" class="btn btn-on-blue"><?= icon('send', 20) ?>Kirim Proposal</a>
    </div>
  </section>

  <div class="layout-aside">
    <div class="stack" style="gap:20px">
      <section class="card" aria-labelledby="judulTentang">
        <h2 id="judulTentang">Tentang</h2>
        <p><?= nl2br(e($detailCompany['description'])) ?></p>
        <?php if (!empty($detailCompany['interest_names'])): ?>
          <h3 class="mt-16" style="font-size:16px;font-weight:500">Minat sponsorship</h3>
          <div class="tag-list"><?php foreach (explode(', ', $detailCompany['interest_names']) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
        <?php if (!empty($detailCompany['objective_names'])): ?>
          <h3 class="mt-16" style="font-size:16px;font-weight:500">Tujuan sponsorship</h3>
          <div class="tag-list"><?php foreach (explode(', ', $detailCompany['objective_names']) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
      </section>
      <?php $gallery = entity_gallery_urls($detailCompany['name']); if ($gallery): ?>
      <section class="card" aria-labelledby="judulGaleri">
        <h2 id="judulGaleri">Kegiatan sponsorship</h2>
        <div class="gallery">
          <?php foreach ($gallery as $gi => $gu): ?>
            <img src="<?= e($gu) ?>" alt="Kegiatan <?= e($detailCompany['name']) ?> <?= $gi + 1 ?>" width="400" height="300" loading="lazy" decoding="async">
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <?php if (!empty($detailPartners)): ?>
        <section class="card" aria-labelledby="judulPartner">
          <h2 id="judulPartner">Partner Kami</h2>
          <p class="muted">Event yang pernah didukung dan sudah disetujui EO-nya untuk ditampilkan.</p>
          <div class="partner-grid">
            <?php foreach ($detailPartners as $dp): ?>
              <div class="partner-tile">
                <?= entity_avatar($dp['eo_name'], $dp['logo_ref'] ?? null) ?>
                <div class="list-row-main"><b><?= e($dp['eo_name']) ?></b><span><?= e($dp['event_name']) ?></span></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <div class="stack" style="gap:20px">
      <section class="card" aria-labelledby="judulKontak">
        <h2 id="judulKontak">Kontak</h2>
        <ul class="list-rows" style="list-style:none;margin:0;padding:0">
          <?php if (!empty($detailCompany['website'])): ?>
            <li class="list-row"><?= icon('globe', 20, 'text-primary') ?><div class="list-row-main"><span>Website</span><b><a href="<?= e($detailCompany['website']) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $detailCompany['website'])) ?></a></b></div>
            </li>
          <?php endif; ?>
          <?php if (!empty($detailCompany['social_media'])): ?>
            <li class="list-row"><?= icon('at', 20, 'text-primary') ?><div class="list-row-main"><span>Media sosial</span><b><?= e($detailCompany['social_media']) ?></b></div>
            </li>
          <?php endif; ?>
          <li class="list-row"><?= icon('user', 20, 'text-primary') ?><div class="list-row-main"><span>PIC</span>
              <?php if (!empty($detailCompany['pic_name']) || !empty($detailCompany['pic_contact'])): ?>
                <b><?= e($detailCompany['pic_name']) ?></b><span><?= e($detailCompany['pic_contact']) ?></span>
              <?php else: ?>
                <b>Disembunyikan</b><span>Hubungi lewat proposal atau Diskusi</span>
              <?php endif; ?>
            </div>
          </li>
        </ul>
      </section>

      <section class="card" id="kirimProposal" aria-labelledby="judulKirim" tabindex="-1">
        <h2 id="judulKirim">Kirim proposal</h2>
        <?php
        $formState = $formState ?? [];
        $propOld = $formState['proposal_old'] ?? null;
        $propErr = $formState['proposal_errors'] ?? [];
        $oversizeErr = (string)($formState['oversize_error'] ?? '');
        $valPropEv = $propOld !== null ? (int)$propOld['event_id'] : (int)($myPublishedEvents[0]['event_id'] ?? 0);
        $valPropAmt = $propOld !== null ? (string)$propOld['requested_amount'] : '25000000';
        $valPropMsg = $propOld !== null ? (string)$propOld['proposal_message'] : '';
        ?>
        <?php if (!is_verified_user($user)): ?>
          <div class="alert-banner alert-warn">
            <div>Akun kamu menunggu verifikasi Admin sebelum bisa mengirim proposal.</div>
          </div>
        <?php elseif (empty($myPublishedEvents)): ?>
          <div class="empty-state" style="padding:16px 0">
            <span class="empty-icon"><?= icon('calendar', 74) ?></span>
            <h3>Belum ada Event dipublikasikan</h3>
            <p>Proposal selalu terkait satu Event. Buat Event dulu.</p>
            <a href="eo.php?tab=events&amp;new=1" class="btn btn-primary btn-empty">Buat Event</a>
          </div>
        <?php else: ?>
          <?php if ($oversizeErr !== ''): ?>
            <div class="alert-banner alert-danger mt-12" role="alert"><?= icon('alert', 20) ?><span><?= e($oversizeErr) ?></span></div>
          <?php endif; ?>
          <?php if (!empty($propErr['form'])): ?>
            <div class="alert-banner alert-danger mt-12" role="alert"><?= icon('alert', 20) ?><span><?= e($propErr['form']) ?></span></div>
          <?php endif; ?>
          <form method="post" action="eo.php?tab=discover&amp;company_id=<?= $cid ?>#kirimProposal" enctype="multipart/form-data" class="stack mt-12" id="proposalForm" data-draft-form="proposalForm"<?= $propOld !== null ? ' data-has-server-old="1"' : '' ?> novalidate>
            <?= csrf_field() ?>
            <?= form_token_field('proposal_' . $cid) ?>
            <input type="hidden" name="action" value="send_proposal" />
            <input type="hidden" name="company_id" value="<?= $cid ?>" />
            <div class="field">
              <label for="propEvent">Event</label>
              <select id="propEvent" name="event_id" required<?= !empty($propErr['event_id']) ? ' aria-invalid="true" aria-describedby="propEventErr"' : '' ?>>
                <?php foreach ($myPublishedEvents as $ev): ?>
                  <option value="<?= (int)$ev['event_id'] ?>" <?= ((int)$ev['event_id'] === $valPropEv) ? 'selected' : '' ?>><?= e($ev['name']) ?> (<?= e($ev['location']) ?>)</option>
                <?php endforeach; ?>
              </select>
              <span class="field-error" id="propEventErr" role="alert"<?= empty($propErr['event_id']) ? ' hidden' : '' ?>><?= e($propErr['event_id'] ?? '') ?></span>
            </div>
            <div class="field">
              <label for="propAmount">Nominal yang diajukan (IDR)</label>
              <input type="number" id="propAmount" name="requested_amount" required min="0" step="500000" value="<?= e($valPropAmt) ?>" inputmode="numeric"<?= !empty($propErr['requested_amount']) ? ' aria-invalid="true" aria-describedby="propAmtErr"' : '' ?> />
              <span class="field-error" id="propAmtErr" role="alert"<?= empty($propErr['requested_amount']) ? ' hidden' : '' ?>><?= e($propErr['requested_amount'] ?? '') ?></span>
            </div>
            <div class="field">
              <label for="propMsg">Pesan pengantar <span class="muted">(opsional)</span></label>
              <textarea id="propMsg" name="proposal_message" rows="3" maxlength="2000" placeholder="Kenapa Event ini cocok dengan audiens dan tujuan <?= e($detailCompany['name']) ?>"<?= !empty($propErr['proposal_message']) ? ' aria-invalid="true" aria-describedby="propMsgErr"' : '' ?>><?= e($valPropMsg) ?></textarea>
              <span class="field-error" id="propMsgErr" role="alert"<?= empty($propErr['proposal_message']) ? ' hidden' : '' ?>><?= e($propErr['proposal_message'] ?? '') ?></span>
            </div>
            <div class="field">
              <div class="space-between">
                <label for="propPdf">Proposal PDF</label>
                <a href="file.php?type=sample_pdf" class="small">Unduh contoh PDF</a>
              </div>
              <input type="file" id="propPdf" name="proposal_pdf" accept="application/pdf,.pdf" required
                data-file-validate data-max-bytes="<?= MAX_PDF_BYTES ?>" data-accept-mimes="application/pdf" data-required="1" data-file-label="Dokumen proposal PDF"
                aria-describedby="propPdfHint propPdfErr"<?= !empty($propErr['proposal_pdf']) ? ' aria-invalid="true"' : '' ?> />
              <span class="hint" id="propPdfHint">PDF, maksimal 5 MB.</span>
              <span class="file-meta" data-file-meta hidden></span>
              <span class="field-error" id="propPdfErr" data-file-error role="alert"<?= empty($propErr['proposal_pdf']) ? ' hidden' : '' ?>><?= e($propErr['proposal_pdf'] ?? '') ?></span>
            </div>
            <button type="submit" class="btn btn-primary w-full" data-loading-text="Mengirim...">Kirim Proposal</button>
          </form>
        <?php endif; ?>
      </section>
    </div>
  </div>

<?php else: ?>

  <div class="page-head search-head">
    <h1>Cari Company</h1>
    <form method="get" action="eo.php" class="search-pill" role="search">
      <input type="hidden" name="tab" value="discover" />
      <?php if ($industryId > 0): ?><input type="hidden" name="industry_id" value="<?= $industryId ?>" /><?php endif; ?>
      <?php if ($city !== ''): ?><input type="hidden" name="city" value="<?= e($city) ?>" /><?php endif; ?>
      <?php if ($interestId > 0): ?><input type="hidden" name="interest_id" value="<?= $interestId ?>" /><?php endif; ?>
      <label for="qCompany" class="sr-only">Cari nama atau deskripsi Company</label>
      <input type="search" id="qCompany" name="q" value="<?= e($q) ?>" placeholder="Cari Company, industri, atau minat" />
      <button type="submit" aria-label="Cari"><?= icon('search', 22) ?></button>
    </form>
  </div>

  <div class="layout-filter">
    <form method="get" action="eo.php" class="card filter-card" aria-labelledby="judulFilter">
      <input type="hidden" name="tab" value="discover" />
      <input type="hidden" name="q" value="<?= e($q) ?>" />
      <h2 id="judulFilter">Filter</h2>
      <div class="stack">
        <div class="field">
          <label for="fIndustry">Industri</label>
          <select id="fIndustry" name="industry_id">
            <option value="0">Semua industri</option>
            <?php foreach ($industries as $ind): ?>
              <option value="<?= (int)$ind['industry_id'] ?>" <?= $industryId === (int)$ind['industry_id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="fCity">Kota</label>
          <input type="text" id="fCity" name="city" value="<?= e($city) ?>" placeholder="Contoh: Jakarta" list="cityList" />
          <datalist id="cityList"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
        </div>
        <div class="field">
          <label for="fInterest">Minat sponsorship</label>
          <select id="fInterest" name="interest_id">
            <option value="0">Semua minat</option>
            <?php foreach ($interests as $int): ?>
              <option value="<?= (int)$int['interest_id'] ?>" <?= $interestId === (int)$int['interest_id'] ? 'selected' : '' ?>><?= e($int['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary w-full">Terapkan Filter</button>
        <?php if ($q !== '' || $industryId > 0 || $city !== '' || $interestId > 0): ?>
          <a href="eo.php?tab=discover" class="btn btn-ghost w-full text-danger">Hapus Filter</a>
        <?php endif; ?>
      </div>
    </form>

    <section aria-labelledby="judulHasil">
      <h2 id="judulHasil" class="sr-only">Hasil pencarian</h2>
      <p class="muted mb-12" aria-live="polite"><?= count($companies) ?> Company ditemukan</p>
      <?php if (empty($companies)): ?>
        <div class="card empty-state">
          <span class="empty-icon"><?= icon('search', 86) ?></span>
          <h3>Tidak ada hasil</h3>
          <p>Coba kata kunci lain atau hapus filter.</p>
          <a href="eo.php?tab=discover" class="btn btn-danger btn-empty">Hapus Filter</a>
        </div>
      <?php else: ?>
        <div class="result-list">
          <?php foreach ($companies as $c): $isSaved = in_array((int)$c['company_id'], $savedIds, true); ?>
            <article class="result-row">
              <div class="result-who">
                <?= entity_photo_url($c['name']) ? event_thumb('lg', $c['name'], 'building') : entity_avatar($c['name'], $c['logo_ref'] ?? null, 'md') ?>
                <div class="list-row-main">
                  <h3><a href="eo.php?tab=discover&amp;company_id=<?= (int)$c['company_id'] ?>" style="color:inherit"><?= e($c['name']) ?></a></h3>
                  <p><?= e($c['industry']) ?> · <?= e($c['location']) ?></p>
                </div>
              </div>
              <div class="result-meta"><b>Minat</b><?= e(mb_strimwidth($c['interest_names'] ?: '-', 0, 70, '…')) ?></div>
              <div class="result-meta"><b>Tujuan</b><?= e(mb_strimwidth($c['objective_names'] ?: '-', 0, 70, '…')) ?></div>
              <div class="result-actions">
                <button type="button" class="btn-icon-pill" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" aria-label="<?= $isSaved ? 'Hapus dari tersimpan' : 'Simpan' ?> <?= e($c['name']) ?>"
                  onclick="toggleSaveAjax(this, 'toggle_save_company', 'company_id', <?= (int)$c['company_id'] ?>)"><?= icon('bookmark', 20) ?></button>
                <a href="eo.php?tab=discover&amp;company_id=<?= (int)$c['company_id'] ?>" class="btn btn-primary btn-sm">Lihat Profil</a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
<?php endif; ?>