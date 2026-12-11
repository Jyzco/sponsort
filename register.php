<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (current_user()) {
    header('Location: ' . role_workspace_url(current_user()['role']));
    exit;
}

$step = (int)($_GET['step'] ?? 1);
if ($step < 1 || $step > 3) $step = 1;

$draft = $_SESSION['reg_draft'] ?? [
    'role' => 'EO',
    'email' => '',
    'password_hash' => '',
    'name' => '',
    'type_or_industry_id' => 0,
    'description' => '',
    'location' => 'Jakarta',
    'website' => '',
    'social_media' => '',
    'pic_name' => '',
    'pic_contact' => '',
    'show_contact' => 0,
];

if ($step === 1 && $_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['role'])) {
    $requestedRole = strtoupper(trim((string)$_GET['role']));
    if (in_array($requestedRole, ['EO', 'COMPANY'], true)) {
        $draft['role'] = $requestedRole;
        $_SESSION['reg_draft'] = $draft;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $postStep = (int)($_POST['step'] ?? 1);

    if ($postStep === 1) {
        $role = ($_POST['role'] ?? '') === 'COMPANY' ? 'COMPANY' : 'EO';
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif (strlen($pass) < 8) {
            $error = 'Kata sandi minimal 8 karakter.';
        } elseif ($pass !== $confirm) {
            $error = 'Konfirmasi kata sandi tidak cocok.';
        } else {
            $exists = db_fetch_one('SELECT user_id FROM user_account WHERE LOWER(email) = ? LIMIT 1', 's', [$email]);
            if ($exists) {
                $error = 'Email tersebut sudah terdaftar. Silakan login atau gunakan email lain.';
            } else {
                $draft['role'] = $role;
                $draft['email'] = $email;
                // Confirm password validated here and never stored (FR-02)
                $draft['password_hash'] = password_hash($pass, PASSWORD_BCRYPT);
                $_SESSION['reg_draft'] = $draft;
                header('Location: register.php?step=2');
                exit;
            }
        }
        $step = 1;
    } elseif ($postStep === 2) {
        if (empty($draft['email']) || empty($draft['password_hash'])) {
            header('Location: register.php?step=1');
            exit;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        $typeOrInd = (int)($_POST['type_or_industry_id'] ?? 0);
        $desc = trim((string)($_POST['description'] ?? ''));
        $location = trim((string)($_POST['location'] ?? ''));
        $website = trim((string)($_POST['website'] ?? ''));
        $social = trim((string)($_POST['social_media'] ?? ''));
        $picName = trim((string)($_POST['pic_name'] ?? ''));
        $picContact = trim((string)($_POST['pic_contact'] ?? ''));
        $showContact = !empty($_POST['show_contact']) ? 1 : 0;

        if (mb_strlen($name) < 3) {
            $error = 'Nama organisasi / perusahaan minimal 3 karakter.';
        } elseif ($typeOrInd <= 0) {
            $error = $draft['role'] === 'COMPANY' ? 'Pilih industri perusahaan.' : 'Pilih tipe organisasi EO.';
        } elseif (mb_strlen($desc) < 15) {
            $error = 'Deskripsi singkat minimal 15 karakter agar calon partner memahami profil Anda.';
        } elseif ($location === '') {
            $error = 'Kota/daerah wajib diisi (tanpa alamat lengkap demi privasi).';
        } else {
            $draft['name'] = mb_substr($name, 0, 150);
            $draft['type_or_industry_id'] = $typeOrInd;
            $draft['description'] = mb_substr($desc, 0, 2000);
            $draft['location'] = mb_substr($location, 0, 100);
            $draft['website'] = mb_substr($website, 0, 500);
            $draft['social_media'] = mb_substr($social, 0, 500);
            $draft['pic_name'] = mb_substr($picName, 0, 150);
            $draft['pic_contact'] = mb_substr($picContact, 0, 150);
            $draft['show_contact'] = $showContact;
            $_SESSION['reg_draft'] = $draft;
            header('Location: register.php?step=3');
            exit;
        }
        $step = 2;
    } elseif ($postStep === 3) {
        if (empty($draft['email']) || empty($draft['name'])) {
            header('Location: register.php?step=1');
            exit;
        }
        $prefA = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['pref_a'] ?? [])))));
        $prefB = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['pref_b'] ?? [])))));

        // Enforce BR-17..BR-20: min 3 and min 2
        if (count($prefA) < 3 || count($prefB) < 2) {
            $error = $draft['role'] === 'COMPANY'
                ? 'Company wajib memilih minimal 3 Sponsorship Interests dan 2 Sponsorship Objectives.'
                : 'Event Organizer wajib memilih minimal 3 Event Categories dan 2 Target Audiences.';
            $step = 3;
        } else {
            try {
                // Atomic Transaction T12: user_account + subtype + preferences
                $newUserId = db_transaction(function () use ($draft, $prefA, $prefB) {
                    $uid = db_insert(
                        'INSERT INTO user_account (email, password_hash, role, is_active, verification_status, created_at)
                         VALUES (?, ?, ?, 1, "PENDING", NOW())',
                        'sss',
                        [$draft['email'], $draft['password_hash'], $draft['role']]
                    );

                    if ($draft['role'] === 'COMPANY') {
                        db_exec(
                            'INSERT INTO company (user_id, role, name, industry_id, description, location, website, social_media, pic_name, pic_contact, show_contact, avatar_color)
                             VALUES (?, "COMPANY", ?, ?, ?, ?, ?, ?, ?, ?, ?, "green")',
                            'isissssssi',
                            [
                                $uid,
                                $draft['name'],
                                $draft['type_or_industry_id'],
                                $draft['description'],
                                $draft['location'],
                                $draft['website'] ?: null,
                                $draft['social_media'] ?: null,
                                $draft['pic_name'] ?: null,
                                $draft['pic_contact'] ?: null,
                                $draft['show_contact'],
                            ]
                        );
                        foreach ($prefA as $iid) {
                            db_exec('INSERT INTO company_interest (company_id, interest_id) VALUES (?, ?)', 'ii', [$uid, $iid]);
                        }
                        foreach ($prefB as $oid) {
                            db_exec('INSERT INTO company_objective (company_id, objective_id) VALUES (?, ?)', 'ii', [$uid, $oid]);
                        }
                    } else {
                        db_exec(
                            'INSERT INTO event_organizer (user_id, role, name, organization_type_id, description, location, website, social_media, pic_name, pic_contact, show_contact, avatar_color)
                             VALUES (?, "EO", ?, ?, ?, ?, ?, ?, ?, ?, ?, "blue")',
                            'isissssssi',
                            [
                                $uid,
                                $draft['name'],
                                $draft['type_or_industry_id'],
                                $draft['description'],
                                $draft['location'],
                                $draft['website'] ?: null,
                                $draft['social_media'] ?: null,
                                $draft['pic_name'] ?: null,
                                $draft['pic_contact'] ?: null,
                                $draft['show_contact'],
                            ]
                        );
                        foreach ($prefA as $cid) {
                            db_exec('INSERT INTO eo_event_category (eo_id, category_id) VALUES (?, ?)', 'ii', [$uid, $cid]);
                        }
                        foreach ($prefB as $aid) {
                            db_exec('INSERT INTO eo_target_audience (eo_id, audience_id) VALUES (?, ?)', 'ii', [$uid, $aid]);
                        }
                    }
                    return $uid;
                });

                unset($_SESSION['reg_draft']);
                login_user($newUserId, $draft['role']);
                redirect_with_flash(
                    role_workspace_url($draft['role']),
                    'success',
                    'Pendaftaran berhasil! Akun berstatus PENDING review Admin (mode explore aktif).'
                );
            } catch (Throwable $e) {
                $error = 'Gagal menyelesaikan pendaftaran: ' . $e->getMessage();
                $step = 3;
            }
        }
    }
}

$industries = db_fetch_all('SELECT industry_id, name FROM industry WHERE is_active = 1 ORDER BY name');
$orgTypes = db_fetch_all('SELECT organization_type_id, name FROM organization_type WHERE is_active = 1 ORDER BY name');
$interests = db_fetch_all('SELECT interest_id, name FROM sponsorship_interest WHERE is_active = 1 ORDER BY interest_id');
$objectives = db_fetch_all('SELECT objective_id, name FROM sponsorship_objective WHERE is_active = 1 ORDER BY objective_id');
$categories = db_fetch_all('SELECT category_id, name FROM event_category WHERE is_active = 1 ORDER BY category_id');
$audiences = db_fetch_all('SELECT audience_id, name FROM target_audience WHERE is_active = 1 ORDER BY audience_id');

$pageTitle = 'SponSort · Pendaftaran & Onboarding';
$bodyClass = 'portal-body';
require __DIR__ . '/includes/header.php';
?>

<div class="portal-shell">
  <header class="portal-header">
    <a href="index.php" class="brand brand-light">
      <span class="brand-mark" style="background:#334EAC">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>
      </span>
      <span>SponSort<span class="brand-dot">.</span></span>
    </a>
    <div class="row gap-12">
      <a href="login.php" class="btn btn-ghost-light btn-sm">Sudah punya akun? Masuk</a>
    </div>
  </header>

  <div class="reg-wrap">
    <div class="portal-card" style="max-width:720px;margin:auto;width:100%">
      <div class="stepper mb-16">
        <div class="step-pill <?= $step === 1 ? 'active' : ($step > 1 ? 'done' : '') ?>">1. Akun &amp; Peran</div>
        <div class="step-pill <?= $step === 2 ? 'active' : ($step > 2 ? 'done' : '') ?>">2. Informasi Dasar</div>
        <div class="step-pill <?= $step === 3 ? 'active' : '' ?>">3. Preferensi (&ge;3 &amp; &ge;2)</div>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert-banner alert-danger mb-16"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($step === 1): ?>
        <h2>Langkah 1: Pilih Peran &amp; Buat Akun</h2>
        <p class="small muted">Pilih apakah Anda mendaftar sebagai Event Organizer atau Perusahaan / Brand Sponsor.</p>
        <form method="post" action="register.php?step=1" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="1" />
          <div class="role-choice-grid">
            <label class="role-choice">
              <input type="radio" name="role" value="EO" <?= $draft['role'] === 'EO' ? 'checked' : '' ?> />
              <div>
                <strong>Event Organizer (EO)</strong>
                <div class="small muted">Buat event, cari perusahaan sponsor, kirim proposal PDF.</div>
              </div>
            </label>
            <label class="role-choice">
              <input type="radio" name="role" value="COMPANY" <?= $draft['role'] === 'COMPANY' ? 'checked' : '' ?> />
              <div>
                <strong>Perusahaan / Brand</strong>
                <div class="small muted">Temukan event relevan, tinjau proposal masuk, buka Discussion Room.</div>
              </div>
            </label>
          </div>
          <div class="field">
            <label for="regEmail">Email Resmi *</label>
            <input type="email" id="regEmail" name="email" required value="<?= e($_POST['email'] ?? $draft['email']) ?>" placeholder="team@organisasi.id" />
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="regPass">Kata Sandi (min. 8 karakter) *</label>
              <input type="password" id="regPass" name="password" required minlength="8" placeholder="Minimal 8 karakter" />
            </div>
            <div class="field">
              <label for="regConfirm">Konfirmasi Kata Sandi *</label>
              <input type="password" id="regConfirm" name="confirm_password" required minlength="8" placeholder="Ulangi kata sandi" />
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-lg w-full">Lanjut ke Informasi Dasar &rarr;</button>
        </form>

      <?php elseif ($step === 2): ?>
        <h2>Langkah 2: Profil Dasar <?= $draft['role'] === 'COMPANY' ? 'Perusahaan' : 'Event Organizer' ?></h2>
        <p class="small muted">Lokasi hanya berupa kota/daerah (bukan alamat lengkap) demi menjaga privasi.</p>
        <form method="post" action="register.php?step=2" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="2" />
          <div class="grid-2">
            <div class="field">
              <label>Nama <?= $draft['role'] === 'COMPANY' ? 'Perusahaan / Brand' : 'Organisasi / EO' ?> *</label>
              <input type="text" name="name" required value="<?= e($_POST['name'] ?? $draft['name']) ?>" placeholder="Contoh: Karya Muda Nusantara" />
            </div>
            <div class="field">
              <label><?= $draft['role'] === 'COMPANY' ? 'Industri *' : 'Tipe Organisasi *' ?></label>
              <select name="type_or_industry_id" required>
                <option value="">-- Pilih --</option>
                <?php if ($draft['role'] === 'COMPANY'): ?>
                  <?php foreach ($industries as $ind): ?>
                    <option value="<?= (int)$ind['industry_id'] ?>" <?= ((int)($_POST['type_or_industry_id'] ?? $draft['type_or_industry_id']) === (int)$ind['industry_id']) ? 'selected' : '' ?>>
                      <?= e($ind['name']) ?>
                    </option>
                  <?php endforeach; ?>
                <?php else: ?>
                  <?php foreach ($orgTypes as $ot): ?>
                    <option value="<?= (int)$ot['organization_type_id'] ?>" <?= ((int)($_POST['type_or_industry_id'] ?? $draft['type_or_industry_id']) === (int)$ot['organization_type_id']) ? 'selected' : '' ?>>
                      <?= e($ot['name']) ?>
                    </option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
          </div>

          <div class="field">
            <label>Kota / Daerah Operasional *</label>
            <input type="text" name="location" list="citySuggestions" required value="<?= e($_POST['location'] ?? $draft['location']) ?>" placeholder="Contoh: Jakarta / Semarang / Bandung" />
            <datalist id="citySuggestions">
              <?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
            </datalist>
          </div>

          <div class="field">
            <label>Deskripsi Singkat Organisasi / Brand *</label>
            <textarea name="description" rows="3" required placeholder="Jelaskan fokus kegiatan, nilai brand, atau jenis event yang biasa dijalankan..."><?= e($_POST['description'] ?? $draft['description']) ?></textarea>
          </div>

          <div class="card card-soft">
            <strong class="small">Informasi Tambahan (Opsional — dapat dilengkapi nanti)</strong>
            <div class="grid-2 mt-8">
              <div class="field">
                <label>Website</label>
                <input type="url" name="website" value="<?= e($_POST['website'] ?? $draft['website']) ?>" placeholder="https://..." />
              </div>
              <div class="field">
                <label>Media Sosial</label>
                <input type="text" name="social_media" value="<?= e($_POST['social_media'] ?? $draft['social_media']) ?>" placeholder="@akun_resmi" />
              </div>
              <div class="field">
                <label>Nama PIC</label>
                <input type="text" name="pic_name" value="<?= e($_POST['pic_name'] ?? $draft['pic_name']) ?>" placeholder="Nama penanggung jawab" />
              </div>
              <div class="field">
                <label>Kontak PIC</label>
                <input type="text" name="pic_contact" value="<?= e($_POST['pic_contact'] ?? $draft['pic_contact']) ?>" placeholder="Email / WhatsApp PIC" />
              </div>
            </div>
            <label class="checkbox-inline mt-8">
              <input type="checkbox" name="show_contact" value="1" <?= !empty($_POST['show_contact'] ?? $draft['show_contact']) ? 'checked' : '' ?> />
              <span class="small">Tampilkan nama &amp; kontak PIC di profil publik</span>
            </label>
          </div>

          <div class="space-between">
            <a href="register.php?step=1" class="btn btn-outline">&larr; Kembali</a>
            <button type="submit" class="btn btn-primary btn-lg">Lanjut ke Preferensi &rarr;</button>
          </div>
        </form>

      <?php else: ?>
        <?php
          $isCmp = $draft['role'] === 'COMPANY';
          $listA = $isCmp ? $interests : $categories;
          $keyA = $isCmp ? 'interest_id' : 'category_id';
          $labelA = $isCmp ? 'Sponsorship Interests (Pilih minimal 3)' : 'Event Categories yang Biasa Diselenggarakan (Pilih minimal 3)';
          $listB = $isCmp ? $objectives : $audiences;
          $keyB = $isCmp ? 'objective_id' : 'audience_id';
          $labelB = $isCmp ? 'Sponsorship Objectives (Pilih minimal 2)' : 'Target Audiences Utama (Pilih minimal 2)';
          $selA = array_map('intval', (array)($_POST['pref_a'] ?? []));
          $selB = array_map('intval', (array)($_POST['pref_b'] ?? []));
        ?>
        <h2>Langkah 3: Preferensi Pencocokan</h2>
        <p class="small muted">Data ini disimpan dalam satu transaksi atomik bersama profil Anda dan digunakan untuk pencocokan rekomendasi.</p>

        <form method="post" action="register.php?step=3" class="stack" id="prefForm">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="3" />

          <div class="field">
            <div class="space-between">
              <label><?= e($labelA) ?> *</label>
              <span class="mono small" id="countPrefA">0 / 3 min</span>
            </div>
            <div class="chip-check-grid mt-8">
              <?php foreach ($listA as $item): $id = (int)$item[$keyA]; ?>
                <label class="chip-check">
                  <input type="checkbox" name="pref_a[]" value="<?= $id ?>" data-group="prefA" <?= in_array($id, $selA, true) ? 'checked' : '' ?> />
                  <span><?= e($item['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="field">
            <div class="space-between">
              <label><?= e($labelB) ?> *</label>
              <span class="mono small" id="countPrefB">0 / 2 min</span>
            </div>
            <div class="chip-check-grid mt-8">
              <?php foreach ($listB as $item): $id = (int)$item[$keyB]; ?>
                <label class="chip-check">
                  <input type="checkbox" name="pref_b[]" value="<?= $id ?>" data-group="prefB" <?= in_array($id, $selB, true) ? 'checked' : '' ?> />
                  <span><?= e($item['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="space-between">
            <a href="register.php?step=2" class="btn btn-outline">&larr; Kembali</a>
            <button type="submit" class="btn btn-primary btn-lg">Selesaikan Pendaftaran</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
