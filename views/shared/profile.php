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
    <h1>Profil Publik &amp; Preferensi</h1>
    <p class="muted small mb-0">Kelola informasi profil, kontrol visibilitas kontak PIC, logo, dan preferensi pencocokan.</p>
  </div>
  <div class="card card-compact" style="min-width:220px">
    <div class="space-between small">
      <strong>Kelengkapan Profil</strong>
      <span class="mono"><?= $completion['percent'] ?>%</span>
    </div>
    <div class="progress-track mt-4">
      <div class="progress-fill" style="width:<?= $completion['percent'] ?>%"></div>
    </div>
    <?php if (!empty($completion['missing'])): ?>
      <div class="small muted mt-4">Belum diisi: <?= e(implode(', ', $completion['missing'])) ?></div>
    <?php endif; ?>
  </div>
</div>

<div class="split-2">
  <div class="card">
    <h3>Informasi Profil Publik</h3>
    <form method="post" action="<?= e($baseUrl) ?>?tab=profile" enctype="multipart/form-data" class="stack mt-14">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile" />

      <div class="row gap-12 align-center">
        <?php if (!empty($profile['logo_ref'])): ?>
          <img src="file.php?type=logo&file=<?= e($profile['logo_ref']) ?>" alt="Logo" class="logo-preview" />
        <?php else: ?>
          <div class="avatar avatar-lg avatar-<?= e($user['avatar_color']) ?>"><?= e(initials($profile['name'])) ?></div>
        <?php endif; ?>
        <div class="field" style="flex:1">
          <label>Logo Organisasi / Brand (PNG/JPG/WEBP, maks 2MB)</label>
          <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp" />
        </div>
      </div>

      <div class="grid-2">
        <div class="field">
          <label>Nama <?= $isCmp ? 'Perusahaan' : 'Event Organizer' ?> *</label>
          <input type="text" name="name" required value="<?= e($profile['name']) ?>" />
        </div>
        <div class="field">
          <label><?= $isCmp ? 'Industri' : 'Tipe Organisasi' ?> *</label>
          <select name="type_or_industry_id" required>
            <?php foreach ($typesList as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= ((int)$t['id'] === $currentTypeId) ? 'selected' : '' ?>><?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label>Kota / Daerah (BR-16: tanpa alamat lengkap) *</label>
        <input type="text" name="location" list="citySuggestionsProf" required value="<?= e($profile['location']) ?>" />
        <datalist id="citySuggestionsProf">
          <?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
        </datalist>
      </div>

      <div class="field">
        <label>Deskripsi Publik *</label>
        <textarea name="description" rows="4" required><?= e($profile['description']) ?></textarea>
      </div>

      <div class="grid-2">
        <div class="field">
          <label>Website</label>
          <input type="url" name="website" value="<?= e($profile['website'] ?? '') ?>" placeholder="https://..." />
        </div>
        <div class="field">
          <label>Media Sosial</label>
          <input type="text" name="social_media" value="<?= e($profile['social_media'] ?? '') ?>" placeholder="@akun" />
        </div>
        <div class="field">
          <label>Nama PIC</label>
          <input type="text" name="pic_name" value="<?= e($profile['pic_name'] ?? '') ?>" />
        </div>
        <div class="field">
          <label>Kontak PIC</label>
          <input type="text" name="pic_contact" value="<?= e($profile['pic_contact'] ?? '') ?>" />
        </div>
      </div>

      <label class="checkbox-inline">
        <input type="checkbox" name="show_contact" value="1" <?= ((int)$profile['show_contact'] === 1) ? 'checked' : '' ?> />
        <span class="small">Tampilkan informasi PIC pada profil publik (kontrol privasi §20)</span>
      </label>

      <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
    </form>
  </div>

  <div class="stack">
    <div class="card">
      <h3>Preferensi <?= $isCmp ? 'Sponsorship Perusahaan' : 'Kategori & Audiens EO' ?></h3>
      <p class="small muted">Aturan bisnis BR-17..BR-20: minimal 3 pilihan pertama dan 2 pilihan kedua.</p>
      <form method="post" action="<?= e($baseUrl) ?>?tab=profile" class="stack mt-14" id="prefForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_preferences" />

        <div class="field">
          <div class="space-between">
            <label><?= $isCmp ? 'Sponsorship Interests (min. 3)' : 'Event Categories (min. 3)' ?></label>
            <span class="mono small" id="countPrefA"><?= count($selectedA) ?> / 3 min</span>
          </div>
          <div class="chip-check-grid mt-8">
            <?php foreach ($listA as $item): $id = (int)$item['id']; ?>
              <label class="chip-check">
                <input type="checkbox" name="pref_a[]" value="<?= $id ?>" data-group="prefA" <?= in_array($id, $selectedA, true) ? 'checked' : '' ?> />
                <span><?= e($item['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="field">
          <div class="space-between">
            <label><?= $isCmp ? 'Sponsorship Objectives (min. 2)' : 'Target Audiences (min. 2)' ?></label>
            <span class="mono small" id="countPrefB"><?= count($selectedB) ?> / 2 min</span>
          </div>
          <div class="chip-check-grid mt-8">
            <?php foreach ($listB as $item): $id = (int)$item['id']; ?>
              <label class="chip-check">
                <input type="checkbox" name="pref_b[]" value="<?= $id ?>" data-group="prefB" <?= in_array($id, $selectedB, true) ? 'checked' : '' ?> />
                <span><?= e($item['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">Perbarui Preferensi</button>
      </form>
    </div>

    <?php if ($isCmp): ?>
      <div class="card">
        <div class="space-between">
          <h3 class="mb-0">Partner Kami (Social Proof)</h3>
          <span class="pill pill-accepted pill-xs"><?= count($partnerLogos) ?> Disetujui EO</span>
        </div>
        <p class="small muted mt-4">Menampilkan Event Organizer yang telah menyetujui penayangan identitasnya di profil perusahaan Anda (view <code>v_company_partner_kami</code>).</p>
        <?php if (empty($partnerLogos)): ?>
          <p class="small muted mb-0">Belum ada logo EO yang disetujui untuk ditampilkan.</p>
        <?php else: ?>
          <div class="partner-grid mt-12">
            <?php foreach ($partnerLogos as $pl): ?>
              <div class="partner-tile">
                <?php if (!empty($pl['logo_ref'])): ?>
                  <img src="file.php?type=logo&file=<?= e($pl['logo_ref']) ?>" alt="<?= e($pl['eo_name']) ?>" class="logo-preview-sm" />
                <?php else: ?>
                  <div class="avatar avatar-<?= e($pl['eo_avatar_color'] ?: 'blue') ?>"><?= e(initials($pl['eo_name'])) ?></div>
                <?php endif; ?>
                <div>
                  <strong class="small"><?= e($pl['eo_name']) ?></strong>
                  <div class="small muted"><?= e($pl['event_name']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
