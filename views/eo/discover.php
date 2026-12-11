<?php
/**
 * EO Discover Companies View (Physical Design T2 + v_company_discovery + v_company_partner_kami + Send Proposal PDF)
 */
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

// Build filtered query on v_company_discovery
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

<div class="page-head">
  <div>
    <h1>Cari Perusahaan / Brand Sponsor</h1>
    <p class="muted small mb-0">Temukan sponsor relevan berdasarkan industri, kota, dan preferensi minat, lalu kirim proposal PDF terkait Event Anda.</p>
  </div>
</div>

<?php if ($detailCompany):
  $isSaved = in_array((int)$detailCompany['company_id'], $savedIds, true);
?>
  <div class="card mb-24">
    <div class="space-between wrap gap-12 mb-12">
      <a href="eo.php?tab=discover" class="btn btn-outline btn-sm">&larr; Kembali ke Direktori</a>
      <div class="row gap-8">
        <button type="button" class="btn btn-outline btn-sm"
                onclick="toggleSaveAjax(this, 'toggle_save_company', 'company_id', <?= (int)$detailCompany['company_id'] ?>)">
          <?= $isSaved ? '&#9733; Tersimpan (Privat)' : '&#9734; Simpan Company' ?>
        </button>
      </div>
    </div>

    <div class="split-2">
      <div>
        <div class="row gap-12 align-center">
          <div class="avatar avatar-lg avatar-<?= e($detailCompany['avatar_color'] ?: 'green') ?>"><?= e(initials($detailCompany['name'])) ?></div>
          <div>
            <h2 class="mb-0"><?= e($detailCompany['name']) ?></h2>
            <div class="small muted"><?= e($detailCompany['industry']) ?> &middot; <?= e($detailCompany['location']) ?></div>
          </div>
        </div>
        <p class="mt-14"><?= nl2br(e($detailCompany['description'])) ?></p>

        <div class="stack gap-8 small">
          <div><strong>Minat Sponsorship:</strong> <?= e($detailCompany['interest_names'] ?: '-') ?></div>
          <div><strong>Tujuan Sponsorship:</strong> <?= e($detailCompany['objective_names'] ?: '-') ?></div>
          <?php if (!empty($detailCompany['website'])): ?>
            <div><strong>Website:</strong> <a href="<?= e($detailCompany['website']) ?>" target="_blank" class="text-primary"><?= e($detailCompany['website']) ?></a></div>
          <?php endif; ?>
          <?php if (!empty($detailCompany['social_media'])): ?>
            <div><strong>Media Sosial:</strong> <?= e($detailCompany['social_media']) ?></div>
          <?php endif; ?>
          <div>
            <strong>Kontak PIC:</strong>
            <?php if (!empty($detailCompany['pic_name']) || !empty($detailCompany['pic_contact'])): ?>
              <?= e($detailCompany['pic_name']) ?> (<?= e($detailCompany['pic_contact']) ?>)
            <?php else: ?>
              <span class="muted">Disembunyikan oleh Company (gunakan Pengajuan Proposal / Chat)</span>
            <?php endif; ?>
          </div>
        </div>

        <?php if (!empty($detailPartners)): ?>
          <div class="mt-16">
            <strong class="small">Partner Kami (Disetujui EO):</strong>
            <div class="partner-grid mt-8">
              <?php foreach ($detailPartners as $dp): ?>
                <div class="partner-tile">
                  <div class="avatar avatar-<?= e($dp['eo_avatar_color'] ?: 'blue') ?>"><?= e(initials($dp['eo_name'])) ?></div>
                  <div>
                    <strong class="small"><?= e($dp['eo_name']) ?></strong>
                    <div class="small muted"><?= e($dp['event_name']) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="card card-soft">
        <h3>Kirim Proposal Sponsorship PDF</h3>
        <?php if (!is_verified_user($user)): ?>
          <div class="alert-banner alert-warn">Akun Anda menunggu verifikasi Admin sebelum dapat mengirim proposal.</div>
        <?php elseif (empty($myPublishedEvents)): ?>
          <div class="alert-banner alert-info">
            Anda belum memiliki Event berstatus <strong>PUBLISHED</strong>.
            <a href="eo.php?tab=events&new=1" class="strong text-primary">Buat Event dulu &rarr;</a>
          </div>
        <?php else: ?>
          <form method="post" action="eo.php?tab=discover" enctype="multipart/form-data" class="stack mt-12">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_proposal" />
            <input type="hidden" name="company_id" value="<?= (int)$detailCompany['company_id'] ?>" />

            <div class="field">
              <label>Pilih Event Terkait (BR-08) *</label>
              <select name="event_id" required>
                <?php foreach ($myPublishedEvents as $ev): ?>
                  <option value="<?= (int)$ev['event_id'] ?>"><?= e($ev['name']) ?> (<?= e($ev['location']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label>Nominal Pengajuan Sponsorship (IDR) *</label>
              <input type="number" name="requested_amount" required min="0" step="500000" value="25000000" />
            </div>

            <div class="field">
              <label>Pesan Pengantar Proposal</label>
              <textarea name="proposal_message" rows="3" placeholder="Jelaskan mengapa event ini relevan dengan target audiens dan objektif perusahaan..."></textarea>
            </div>

            <div class="field">
              <div class="space-between">
                <label>Unggah Proposal PDF (maks. 5 MB) *</label>
                <a href="file.php?type=sample_pdf" class="small text-primary">Unduh Contoh PDF</a>
              </div>
              <input type="file" name="proposal_pdf" accept="application/pdf,.pdf" required />
            </div>

            <button type="submit" class="btn btn-primary w-full">Kirim Proposal Sponsorship</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<form method="get" action="eo.php" class="card filter-bar mb-20">
  <input type="hidden" name="tab" value="discover" />
  <div class="filter-grid">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau deskripsi perusahaan..." />
    <select name="industry_id">
      <option value="0">Semua Industri</option>
      <?php foreach ($industries as $ind): ?>
        <option value="<?= (int)$ind['industry_id'] ?>" <?= $industryId === (int)$ind['industry_id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="city" value="<?= e($city) ?>" placeholder="Kota (mis. Jakarta)" />
    <select name="interest_id">
      <option value="0">Semua Minat Sponsor</option>
      <?php foreach ($interests as $int): ?>
        <option value="<?= (int)$int['interest_id'] ?>" <?= $interestId === (int)$int['interest_id'] ? 'selected' : '' ?>><?= e($int['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="eo.php?tab=discover" class="btn btn-outline btn-sm">Reset</a>
  </div>
</form>

<?php if (empty($companies)): ?>
  <div class="card empty-state">
    <h3>Tidak Ada Perusahaan yang Cocok</h3>
    <p class="muted small mb-0">Coba ubah kata kunci atau reset filter pencarian.</p>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($companies as $c): $isSaved = in_array((int)$c['company_id'], $savedIds, true); ?>
      <div class="card entity-card">
        <div class="space-between align-start gap-8">
          <div class="row gap-12 align-center">
            <div class="avatar avatar-<?= e($c['avatar_color'] ?: 'green') ?>"><?= e(initials($c['name'])) ?></div>
            <div>
              <h3 class="mb-0"><?= e($c['name']) ?></h3>
              <div class="small muted"><?= e($c['industry']) ?> &middot; <?= e($c['location']) ?></div>
            </div>
          </div>
          <button type="button" class="btn-icon-pill" title="Simpan Company secara privat"
                  onclick="toggleSaveAjax(this, 'toggle_save_company', 'company_id', <?= (int)$c['company_id'] ?>)">
            <?= $isSaved ? '&#9733;' : '&#9734;' ?>
          </button>
        </div>

        <p class="small muted mt-12"><?= e(mb_strimwidth($c['description'], 0, 120, '...')) ?></p>
        <div class="small mt-8">
          <strong>Minat:</strong> <span class="muted"><?= e($c['interest_names'] ?: '-') ?></span>
        </div>
        <div class="small mt-4">
          <strong>Tujuan:</strong> <span class="muted"><?= e($c['objective_names'] ?: '-') ?></span>
        </div>

        <div class="row gap-8 mt-14">
          <a href="eo.php?tab=discover&company_id=<?= (int)$c['company_id'] ?>" class="btn btn-primary btn-sm w-full">Lihat Profil &amp; Ajukan Proposal</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
