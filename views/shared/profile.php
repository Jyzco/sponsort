<?php
// View bersama pengaturan profil organisasi, unggah logo, dan preferensi (3+2).

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];
$role = $user['role'];
$isCmp = $role === 'COMPANY';
$baseUrl = role_workspace_url($role);
$profile = $user['profile'];
$completion = calculate_profile_completion($profile);
$formState = $formState ?? [];

$typesList = $isCmp
  ? db_fetch_all('SELECT industry_id AS id, name FROM industry WHERE is_active = 1 ORDER BY name')
  : db_fetch_all('SELECT organization_type_id AS id, name FROM organization_type WHERE is_active = 1 ORDER BY name');
$currentTypeId = (int)($isCmp ? $profile['industry_id'] : $profile['organization_type_id']);

$listA = $isCmp
  ? db_fetch_all('SELECT interest_id AS id, name FROM sponsorship_interest WHERE is_active = 1 ORDER BY interest_id')
  : db_fetch_all('SELECT category_id AS id, name FROM event_category WHERE is_active = 1 ORDER BY category_id');
$listB = $isCmp
  ? db_fetch_all('SELECT objective_id AS id, name FROM sponsorship_objective WHERE is_active = 1 ORDER BY objective_id')
  : db_fetch_all('SELECT audience_id AS id, name FROM target_audience WHERE is_active = 1 ORDER BY audience_id');

$selectedA = array_map(
  'intval',
  array_column(
    $isCmp
      ? db_fetch_all('SELECT interest_id AS id FROM company_interest WHERE company_id = ?', 'i', [$uid])
      : db_fetch_all('SELECT category_id AS id FROM eo_event_category WHERE eo_id = ?', 'i', [$uid]),
    'id'
  )
);
$selectedB = array_map(
  'intval',
  array_column(
    $isCmp
      ? db_fetch_all('SELECT objective_id AS id FROM company_objective WHERE company_id = ?', 'i', [$uid])
      : db_fetch_all('SELECT audience_id AS id FROM eo_target_audience WHERE eo_id = ?', 'i', [$uid]),
    'id'
  )
);

$partnerLogos = $isCmp
  ? db_fetch_all('SELECT * FROM v_company_partner_kami WHERE company_id = ? ORDER BY decided_at DESC', 'i', [$uid])
  : [];

$pOld = $formState['profile_old'] ?? null;
$pErr = $formState['profile_errors'] ?? [];
$prefOld = $formState['pref_old'] ?? null;
$prefErr = $formState['pref_errors'] ?? [];
$oversizeErr = (string)($formState['oversize_error'] ?? '');

$valName = $pOld !== null ? (string)$pOld['name'] : (string)($profile['name'] ?? '');
$valType = $pOld !== null ? (int)$pOld['type_or_industry_id'] : $currentTypeId;
$valLoc = $pOld !== null ? (string)$pOld['location'] : (string)($profile['location'] ?? '');
$valDesc = $pOld !== null ? (string)$pOld['description'] : (string)($profile['description'] ?? '');
$valWeb = $pOld !== null ? (string)$pOld['website'] : (string)($profile['website'] ?? '');
$valSoc = $pOld !== null ? (string)$pOld['social_media'] : (string)($profile['social_media'] ?? '');
$valPic = $pOld !== null ? (string)$pOld['pic_name'] : (string)($profile['pic_name'] ?? '');
$valPicC = $pOld !== null ? (string)$pOld['pic_contact'] : (string)($profile['pic_contact'] ?? '');
$valShowPic = $pOld !== null ? ((int)$pOld['show_contact'] === 1) : ((int)($profile['show_contact'] ?? 0) === 1);

$valPrefA = $prefOld !== null ? $prefOld['pref_a'] : $selectedA;
$valPrefB = $prefOld !== null ? $prefOld['pref_b'] : $selectedB;
?>

<div class="page-head">
  <div>
    <h1>Edit profil</h1>
    <p>Profil ini dilihat <?= $isCmp ? 'Event Organizer' : 'Company' ?> saat menilai kecocokan.</p>
  </div>
</div>

<?php if ($oversizeErr !== ''): ?>
  <div class="alert-banner alert-danger mb-16" role="alert"><?= icon('alert', 20) ?><span><?= e($oversizeErr) ?></span></div>
<?php endif; ?>

<div class="layout-aside">
  <div class="stack" style="gap:20px">
    <form method="post" action="<?= e($baseUrl) ?>?tab=profile" enctype="multipart/form-data" class="card" id="profileForm" data-draft-form="profileForm"<?= $pOld !== null ? ' data-has-server-old="1"' : '' ?> aria-labelledby="judulProfil" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile" />

      <?php if (!empty($pErr['form'])): ?>
        <div class="alert-banner alert-danger mb-16" role="alert"><?= icon('alert', 20) ?><span><?= e($pErr['form']) ?></span></div>
      <?php endif; ?>

      <div class="form-section">
        <h2 id="judulProfil">Logo</h2>
        <div class="logo-field">
          <?= entity_avatar($profile['name'], $profile['logo_ref'] ?? null, 'xl') ?>
          <div class="field" style="flex:1">
            <label for="pfLogo">Ganti logo</label>
            <input type="file" id="pfLogo" name="logo_file" accept="image/png,image/jpeg,image/webp"
              data-file-validate data-max-bytes="<?= MAX_LOGO_BYTES ?>" data-accept-mimes="image/png,image/jpeg,image/webp" data-file-label="Logo"
              aria-describedby="pfLogoHint pfLogoErr"<?= !empty($pErr['logo_file']) ? ' aria-invalid="true"' : '' ?> />
            <span class="hint" id="pfLogoHint">PNG, JPG, atau WEBP, maksimal 2 MB.</span>
            <span class="file-meta" data-file-meta hidden></span>
            <span class="field-error" id="pfLogoErr" data-file-error role="alert"<?= empty($pErr['logo_file']) ? ' hidden' : '' ?>><?= e($pErr['logo_file'] ?? '') ?></span>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Info dasar</h2>
        <div class="form-grid">
          <div class="field span-2">
            <label for="pfName">Nama <?= $isCmp ? 'Company' : 'organisasi' ?></label>
            <input type="text" id="pfName" name="name" required maxlength="150" value="<?= e($valName) ?>"<?= !empty($pErr['name']) ? ' aria-invalid="true" aria-describedby="pfNameErr"' : '' ?> />
            <span class="field-error" id="pfNameErr" role="alert"<?= empty($pErr['name']) ? ' hidden' : '' ?>><?= e($pErr['name'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="pfType"><?= $isCmp ? 'Industri' : 'Tipe organisasi' ?></label>
            <select id="pfType" name="type_or_industry_id" required<?= !empty($pErr['type_or_industry_id']) ? ' aria-invalid="true" aria-describedby="pfTypeErr"' : '' ?>>
              <?php foreach ($typesList as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= ((int)$t['id'] === $valType) ? 'selected' : '' ?>><?= e($t['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="field-error" id="pfTypeErr" role="alert"<?= empty($pErr['type_or_industry_id']) ? ' hidden' : '' ?>><?= e($pErr['type_or_industry_id'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="pfCity">Kota</label>
            <input type="text" id="pfCity" name="location" list="citySuggestionsProf" required maxlength="100" value="<?= e($valLoc) ?>"<?= !empty($pErr['location']) ? ' aria-invalid="true" aria-describedby="pfCityErr"' : '' ?> />
            <datalist id="citySuggestionsProf"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
            <span class="field-error" id="pfCityErr" role="alert"<?= empty($pErr['location']) ? ' hidden' : '' ?>><?= e($pErr['location'] ?? '') ?></span>
          </div>
          <div class="field span-2">
            <label for="pfDesc">Tentang</label>
            <textarea id="pfDesc" name="description" rows="5" required maxlength="2000"<?= !empty($pErr['description']) ? ' aria-invalid="true" aria-describedby="pfDescErr"' : '' ?>><?= e($valDesc) ?></textarea>
            <span class="field-error" id="pfDescErr" role="alert"<?= empty($pErr['description']) ? ' hidden' : '' ?>><?= e($pErr['description'] ?? '') ?></span>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Kontak</h2>
        <div class="form-grid">
          <div class="field">
            <label for="pfWeb">Website</label>
            <input type="url" id="pfWeb" name="website" maxlength="500" value="<?= e($valWeb) ?>" placeholder="https://"<?= !empty($pErr['website']) ? ' aria-invalid="true" aria-describedby="pfWebErr"' : '' ?> />
            <span class="field-error" id="pfWebErr" role="alert"<?= empty($pErr['website']) ? ' hidden' : '' ?>><?= e($pErr['website'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="pfSoc">Media sosial</label>
            <input type="text" id="pfSoc" name="social_media" maxlength="500" value="<?= e($valSoc) ?>" placeholder="@akun"<?= !empty($pErr['social_media']) ? ' aria-invalid="true" aria-describedby="pfSocErr"' : '' ?> />
            <span class="field-error" id="pfSocErr" role="alert"<?= empty($pErr['social_media']) ? ' hidden' : '' ?>><?= e($pErr['social_media'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="pfPic">Nama PIC</label>
            <input type="text" id="pfPic" name="pic_name" maxlength="150" value="<?= e($valPic) ?>"<?= !empty($pErr['pic_name']) ? ' aria-invalid="true" aria-describedby="pfPicErr"' : '' ?> />
            <span class="field-error" id="pfPicErr" role="alert"<?= empty($pErr['pic_name']) ? ' hidden' : '' ?>><?= e($pErr['pic_name'] ?? '') ?></span>
          </div>
          <div class="field">
            <label for="pfPicC">Kontak PIC</label>
            <input type="text" id="pfPicC" name="pic_contact" maxlength="150" value="<?= e($valPicC) ?>"<?= !empty($pErr['pic_contact']) ? ' aria-invalid="true" aria-describedby="pfPicCErr"' : '' ?> />
            <span class="field-error" id="pfPicCErr" role="alert"<?= empty($pErr['pic_contact']) ? ' hidden' : '' ?>><?= e($pErr['pic_contact'] ?? '') ?></span>
          </div>
        </div>
        <label class="checkbox-inline mt-8">
          <input type="checkbox" name="show_contact" value="1" <?= $valShowPic ? 'checked' : '' ?> />
          <span>Tampilkan PIC di profil</span>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">Simpan Profil</button>
      </div>
    </form>

    <form method="post" action="<?= e($baseUrl) ?>?tab=profile" class="card" id="prefForm" aria-labelledby="judulPref">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_preferences" />
      <h2 id="judulPref">Preferensi</h2>
      <p class="muted">Dipakai untuk mencocokkan <?= $isCmp ? 'Event' : 'Company' ?> yang relevan.</p>
      <?php if (!empty($prefErr['form'])): ?>
        <div class="alert-banner alert-danger mb-16" role="alert"><?= icon('alert', 20) ?><span><?= e($prefErr['form']) ?></span></div>
      <?php endif; ?>
      <fieldset class="field" style="border:0;padding:0;margin:16px 0" aria-labelledby="lblPA">
        <div class="space-between">
          <span class="label" id="lblPA" style="font-size:15px;font-weight:500"><?= $isCmp ? 'Minat sponsorship' : 'Kategori Event' ?>, minimal 3</span>
          <span class="pill pill-xs" id="countPrefA" aria-live="polite"><?= count($valPrefA) ?> / 3 min</span>
        </div>
        <div class="chip-check-grid mt-8">
          <?php foreach ($listA as $item): $id = (int)$item['id']; ?>
            <label class="chip-check"><input type="checkbox" name="pref_a[]" value="<?= $id ?>" data-group="prefA" <?= in_array($id, $valPrefA, true) ? 'checked' : '' ?> /><span><?= e($item['name']) ?></span></label>
          <?php endforeach; ?>
        </div>
        <span class="field-error mt-8" id="errPrefA" role="alert"<?= empty($prefErr['pref_a']) ? ' hidden' : '' ?>><?= e($prefErr['pref_a'] ?? '') ?></span>
      </fieldset>
      <fieldset class="field" style="border:0;padding:0;margin:0" aria-labelledby="lblPB">
        <div class="space-between">
          <span class="label" id="lblPB" style="font-size:15px;font-weight:500"><?= $isCmp ? 'Tujuan sponsorship' : 'Target audiens' ?>, minimal 2</span>
          <span class="pill pill-xs" id="countPrefB" aria-live="polite"><?= count($valPrefB) ?> / 2 min</span>
        </div>
        <div class="chip-check-grid mt-8">
          <?php foreach ($listB as $item): $id = (int)$item['id']; ?>
            <label class="chip-check"><input type="checkbox" name="pref_b[]" value="<?= $id ?>" data-group="prefB" <?= in_array($id, $valPrefB, true) ? 'checked' : '' ?> /><span><?= e($item['name']) ?></span></label>
          <?php endforeach; ?>
        </div>
        <span class="field-error mt-8" id="errPrefB" role="alert"<?= empty($prefErr['pref_b']) ? ' hidden' : '' ?>><?= e($prefErr['pref_b'] ?? '') ?></span>
      </fieldset>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">Simpan Preferensi</button>
      </div>
    </form>
  </div>

  <aside class="stack" style="gap:20px">
    <section class="card" aria-labelledby="judulLengkap">
      <h2 id="judulLengkap">Kelengkapan profil</h2>
      <div class="space-between"><span class="muted">Terisi</span><b class="num"><?= $completion['percent'] ?>%</b></div>
      <div class="progress-track mt-8" role="progressbar" aria-valuenow="<?= $completion['percent'] ?>" aria-valuemin="0" aria-valuemax="100" aria-labelledby="judulLengkap">
        <div class="progress-fill" style="width:<?= $completion['percent'] ?>%"></div>
      </div>
      <?php if (!empty($completion['missing'])): ?>
        <p class="muted mt-12 mb-0">Belum diisi: <?= e(implode(', ', $completion['missing'])) ?></p>
      <?php endif; ?>
    </section>

    <section class="focus-card" aria-labelledby="judulPreview">
      <h2 id="judulPreview">Pratinjau profil</h2>
      <div class="card" style="color:var(--app-ink)">
        <div class="list-row" style="padding:0 0 12px;border:0">
          <?= entity_avatar($profile['name'], $profile['logo_ref'] ?? null, 'md') ?>
          <div class="list-row-main"><b><?= e($profile['name']) ?></b><span><?= e($isCmp ? ($profile['industry_name'] ?? '') : ($profile['organization_type_name'] ?? '')) ?> · <?= e($profile['location']) ?></span></div>
        </div>
        <p class="muted mb-0" style="font-size:14px"><?= e(mb_strimwidth((string)$profile['description'], 0, 180, '…')) ?></p>
      </div>
    </section>

    <?php if ($isCmp): ?>
      <section class="card" aria-labelledby="judulPK">
        <h2 id="judulPK">Partner Kami</h2>
        <p class="muted">EO yang sudah setuju ditampilkan di profil kamu.</p>
        <?php if (empty($partnerLogos)): ?>
          <p class="muted mb-0">Belum ada. Permintaan dikirim otomatis saat kamu menerima proposal.</p>
        <?php else: ?>
          <div class="stack" style="gap:8px">
            <?php foreach ($partnerLogos as $pl): ?>
              <div class="partner-tile">
                <?= entity_avatar($pl['eo_name'], $pl['logo_ref'] ?? null) ?>
                <div class="list-row-main"><b><?= e($pl['eo_name']) ?></b><span><?= e($pl['event_name']) ?></span></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </aside>
</div>
