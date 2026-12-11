<?php
/**
 * Shared Profile & Preferences Editor (EO & Company)
 * Also renders "Partner Kami" showcase on Company profile (v_company_partner_kami).
 */
$uid = (int)$user['user_id'];
$role = $user['role'];
$isCmp = $role === 'COMPANY';
$baseUrl = role_workspace_url($role);
$profile = $user['profile'];
$completion = calculate_profile_completion($profile);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'update_profile') {
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 150);
        $typeOrInd = (int)($_POST['type_or_industry_id'] ?? 0);
        $location = mb_substr(trim((string)($_POST['location'] ?? '')), 0, 100);
        $description = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 2000);
        $website = mb_substr(trim((string)($_POST['website'] ?? '')), 0, 500);
        $social = mb_substr(trim((string)($_POST['social_media'] ?? '')), 0, 500);
        $picName = mb_substr(trim((string)($_POST['pic_name'] ?? '')), 0, 150);
        $picContact = mb_substr(trim((string)($_POST['pic_contact'] ?? '')), 0, 150);
        $showContact = !empty($_POST['show_contact']) ? 1 : 0;
        $logoRef = $profile['logo_ref'] ?? null;

        try {
            if ($name === '' || $location === '' || $description === '' || $typeOrInd <= 0) {
                throw new RuntimeException('Nama, kategori/industri, lokasi kota, dan deskripsi wajib diisi.');
            }
            if (!empty($_FILES['logo_file']['name'])) {
                $logoRef = handle_logo_upload($_FILES['logo_file']);
            }
            if ($isCmp) {
                db_exec(
                    'UPDATE company SET name = ?, industry_id = ?, description = ?, location = ?, logo_ref = ?, website = ?, social_media = ?, pic_name = ?, pic_contact = ?, show_contact = ? WHERE user_id = ?',
                    'sisssssssii',
                    [$name, $typeOrInd, $description, $location, $logoRef, $website ?: null, $social ?: null, $picName ?: null, $picContact ?: null, $showContact, $uid]
                );
            } else {
                db_exec(
                    'UPDATE event_organizer SET name = ?, organization_type_id = ?, description = ?, location = ?, logo_ref = ?, website = ?, social_media = ?, pic_name = ?, pic_contact = ?, show_contact = ? WHERE user_id = ?',
                    'sisssssssii',
                    [$name, $typeOrInd, $description, $location, $logoRef, $website ?: null, $social ?: null, $picName ?: null, $picContact ?: null, $showContact, $uid]
                );
            }
            redirect_with_flash($baseUrl . '?tab=profile', 'success', 'Profil organisasi berhasil diperbarui.');
        } catch (Throwable $e) {
            redirect_with_flash($baseUrl . '?tab=profile', 'danger', $e->getMessage());
        }
    } elseif ($postAction === 'update_preferences') {
        $prefA = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['pref_a'] ?? [])))));
        $prefB = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['pref_b'] ?? [])))));

        if (count($prefA) < 3 || count($prefB) < 2) {
            redirect_with_flash($baseUrl . '?tab=profile', 'danger', 'Wajib memilih minimal 3 item utama dan 2 item pendukung (BR-17 s.d. BR-20).');
        }

        db_transaction(function () use ($isCmp, $uid, $prefA, $prefB) {
            if ($isCmp) {
                db_exec('DELETE FROM company_interest WHERE company_id = ?', 'i', [$uid]);
                db_exec('DELETE FROM company_objective WHERE company_id = ?', 'i', [$uid]);
                foreach ($prefA as $id) db_exec('INSERT INTO company_interest (company_id, interest_id) VALUES (?, ?)', 'ii', [$uid, $id]);
                foreach ($prefB as $id) db_exec('INSERT INTO company_objective (company_id, objective_id) VALUES (?, ?)', 'ii', [$uid, $id]);
            } else {
                db_exec('DELETE FROM eo_event_category WHERE eo_id = ?', 'i', [$uid]);
                db_exec('DELETE FROM eo_target_audience WHERE eo_id = ?', 'i', [$uid]);
                foreach ($prefA as $id) db_exec('INSERT INTO eo_event_category (eo_id, category_id) VALUES (?, ?)', 'ii', [$uid, $id]);
                foreach ($prefB as $id) db_exec('INSERT INTO eo_target_audience (eo_id, audience_id) VALUES (?, ?)', 'ii', [$uid, $id]);
            }
        });
        redirect_with_flash($baseUrl . '?tab=profile', 'success', 'Preferensi pencocokan berhasil disimpan.');
    }
}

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
?>

<div class="page-head">
  <div>
    <h1>Edit profil</h1>
    <p>Profil ini dilihat <?= $isCmp ? 'Event Organizer' : 'Company' ?> saat menilai kecocokan.</p>
  </div>
</div>

<div class="layout-aside">
  <div class="stack" style="gap:20px">
    <form method="post" action="<?= e($baseUrl) ?>?tab=profile" enctype="multipart/form-data" class="card" aria-labelledby="judulProfil">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile" />

      <div class="form-section">
        <h2 id="judulProfil">Logo</h2>
        <div class="logo-field">
          <?= entity_avatar($profile['name'], $profile['logo_ref'] ?? null, 'xl') ?>
          <div class="field" style="flex:1">
            <label for="pfLogo">Ganti logo</label>
            <input type="file" id="pfLogo" name="logo_file" accept="image/png,image/jpeg,image/webp" aria-describedby="pfLogoHint" />
            <span class="hint" id="pfLogoHint">PNG, JPG, atau WEBP, maksimal 2 MB.</span>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Info dasar</h2>
        <div class="form-grid">
          <div class="field span-2">
            <label for="pfName">Nama <?= $isCmp ? 'Company' : 'organisasi' ?></label>
            <input type="text" id="pfName" name="name" required value="<?= e($profile['name']) ?>" />
          </div>
          <div class="field">
            <label for="pfType"><?= $isCmp ? 'Industri' : 'Tipe organisasi' ?></label>
            <select id="pfType" name="type_or_industry_id" required>
              <?php foreach ($typesList as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= ((int)$t['id'] === $currentTypeId) ? 'selected' : '' ?>><?= e($t['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="pfCity">Kota</label>
            <input type="text" id="pfCity" name="location" list="citySuggestionsProf" required value="<?= e($profile['location']) ?>" />
            <datalist id="citySuggestionsProf"><?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="field span-2">
            <label for="pfDesc">Tentang</label>
            <textarea id="pfDesc" name="description" rows="5" required><?= e($profile['description']) ?></textarea>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h2>Kontak</h2>
        <div class="form-grid">
          <div class="field">
            <label for="pfWeb">Website</label>
            <input type="url" id="pfWeb" name="website" value="<?= e($profile['website'] ?? '') ?>" placeholder="https://" />
          </div>
          <div class="field">
            <label for="pfSoc">Media sosial</label>
            <input type="text" id="pfSoc" name="social_media" value="<?= e($profile['social_media'] ?? '') ?>" placeholder="@akun" />
          </div>
          <div class="field">
            <label for="pfPic">Nama PIC</label>
            <input type="text" id="pfPic" name="pic_name" value="<?= e($profile['pic_name'] ?? '') ?>" />
          </div>
          <div class="field">
            <label for="pfPicC">Kontak PIC</label>
            <input type="text" id="pfPicC" name="pic_contact" value="<?= e($profile['pic_contact'] ?? '') ?>" />
          </div>
        </div>
        <label class="checkbox-inline mt-8">
          <input type="checkbox" name="show_contact" value="1" <?= ((int)$profile['show_contact'] === 1) ? 'checked' : '' ?> />
          <span>Tampilkan PIC di profil</span>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Profil</button>
      </div>
    </form>

    <form method="post" action="<?= e($baseUrl) ?>?tab=profile" class="card" id="prefForm" aria-labelledby="judulPref">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_preferences" />
      <h2 id="judulPref">Preferensi</h2>
      <p class="muted">Dipakai untuk mencocokkan <?= $isCmp ? 'Event' : 'Company' ?> yang relevan.</p>
      <fieldset class="field" style="border:0;padding:0;margin:16px 0" aria-labelledby="lblPA">
        <div class="space-between">
          <span class="label" id="lblPA" style="font-size:15px;font-weight:500"><?= $isCmp ? 'Minat sponsorship' : 'Kategori Event' ?>, minimal 3</span>
          <span class="pill pill-xs" id="countPrefA" aria-live="polite"><?= count($selectedA) ?> / 3 min</span>
        </div>
        <div class="chip-check-grid mt-8">
          <?php foreach ($listA as $item): $id = (int)$item['id']; ?>
            <label class="chip-check"><input type="checkbox" name="pref_a[]" value="<?= $id ?>" data-group="prefA" <?= in_array($id, $selectedA, true) ? 'checked' : '' ?> /><span><?= e($item['name']) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset class="field" style="border:0;padding:0;margin:0" aria-labelledby="lblPB">
        <div class="space-between">
          <span class="label" id="lblPB" style="font-size:15px;font-weight:500"><?= $isCmp ? 'Tujuan sponsorship' : 'Target audiens' ?>, minimal 2</span>
          <span class="pill pill-xs" id="countPrefB" aria-live="polite"><?= count($selectedB) ?> / 2 min</span>
        </div>
        <div class="chip-check-grid mt-8">
          <?php foreach ($listB as $item): $id = (int)$item['id']; ?>
            <label class="chip-check"><input type="checkbox" name="pref_b[]" value="<?= $id ?>" data-group="prefB" <?= in_array($id, $selectedB, true) ? 'checked' : '' ?> /><span><?= e($item['name']) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Preferensi</button>
      </div>
    </form>
  </div>

  <aside class="stack" style="gap:20px">
    <section class="card" aria-labelledby="judulLengkap">
      <h2 id="judulLengkap">Kelengkapan profil</h2>
      <div class="space-between"><span class="muted">Terisi</span><b class="num"><?= $completion['percent'] ?>%</b></div>
      <div class="progress-track mt-8" role="progressbar" aria-valuenow="<?= $completion['percent'] ?>" aria-valuemin="0" aria-valuemax="100" aria-labelledby="judulLengkap"><div class="progress-fill" style="width:<?= $completion['percent'] ?>%"></div></div>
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
