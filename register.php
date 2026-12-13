<?php
// Pendaftaran akun 3 langkah (akun, profil organisasi, preferensi) berbasis session draft.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (current_user()) {
    header('Location: ' . role_workspace_url(current_user()['role']), true, 303);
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($step === 2 && (empty($draft['email']) || empty($draft['password_hash']))) {
        header('Location: register.php?step=1', true, 303);
        exit;
    }
    if ($step === 3 && (empty($draft['email']) || empty($draft['password_hash']) || empty($draft['name']) || empty($draft['type_or_industry_id']))) {
        $targetStep = (empty($draft['email']) || empty($draft['password_hash'])) ? 1 : 2;
        header('Location: register.php?step=' . $targetStep, true, 303);
        exit;
    }
    if ($step === 1 && isset($_GET['role'])) {
        $requestedRole = strtoupper(trim((string)$_GET['role']));
        if (in_array($requestedRole, ['EO', 'COMPANY'], true)) {
            $draft['role'] = $requestedRole;
            $_SESSION['reg_draft'] = $draft;
        }
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $postStep = (int)($_POST['step'] ?? 1);

    if ($postStep === 1) {
        $rawRole = strtoupper(trim((string)($_POST['role'] ?? '')));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!in_array($rawRole, ['EO', 'COMPANY'], true)) {
            $error = 'Pilihan peran tidak valid. Pilih Event Organizer atau Company.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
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
                $draft['role'] = $rawRole;
                $draft['email'] = $email;
                // Konfirmasi password divalidasi di sini dan tidak pernah disimpan (FR-02).
                $draft['password_hash'] = password_hash($pass, PASSWORD_BCRYPT);
                $_SESSION['reg_draft'] = $draft;
                header('Location: register.php?step=2', true, 303);
                exit;
            }
        }
        if (in_array($rawRole, ['EO', 'COMPANY'], true)) {
            $draft['role'] = $rawRole;
        }
        $step = 1;
    } elseif ($postStep === 2) {
        if (empty($draft['email']) || empty($draft['password_hash'])) {
            header('Location: register.php?step=1', true, 303);
            exit;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        $typeOrInd = parse_strict_nonneg_int($_POST['type_or_industry_id'] ?? '0', 999999999) ?? 0;
        $desc = trim((string)($_POST['description'] ?? ''));
        $location = trim((string)($_POST['location'] ?? ''));
        $website = trim((string)($_POST['website'] ?? ''));
        $social = trim((string)($_POST['social_media'] ?? ''));
        $picName = trim((string)($_POST['pic_name'] ?? ''));
        $picContact = trim((string)($_POST['pic_contact'] ?? ''));
        $showContact = !empty($_POST['show_contact']) ? 1 : 0;

        $validTypeRow = $typeOrInd > 0
            ? ($draft['role'] === 'COMPANY'
                ? db_fetch_one('SELECT industry_id FROM industry WHERE industry_id = ? AND is_active = 1 LIMIT 1', 'i', [$typeOrInd])
                : db_fetch_one('SELECT organization_type_id FROM organization_type WHERE organization_type_id = ? AND is_active = 1 LIMIT 1', 'i', [$typeOrInd]))
            : null;
        $websiteBad = false;
        if ($website !== '') {
            $scheme = strtolower((string)parse_url($website, PHP_URL_SCHEME));
            if (mb_strlen($website) > 500 || !filter_var($website, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                $websiteBad = true;
            }
        }

        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $error = 'Nama organisasi / perusahaan harus 3 sampai 150 karakter.';
        } elseif (!$validTypeRow) {
            $error = $draft['role'] === 'COMPANY' ? 'Pilih industri perusahaan yang valid.' : 'Pilih tipe organisasi EO yang valid.';
        } elseif (mb_strlen($desc) < 15 || mb_strlen($desc) > 2000) {
            $error = 'Deskripsi singkat harus 15 sampai 2000 karakter.';
        } elseif ($location === '' || mb_strlen($location) > 100) {
            $error = 'Kota/daerah wajib diisi (maks. 100 karakter).';
        } elseif ($websiteBad) {
            $error = 'URL website harus diawali http:// atau https:// (maks. 500 karakter).';
        } elseif (mb_strlen($social) > 500 || mb_strlen($picName) > 150 || mb_strlen($picContact) > 150) {
            $error = 'Media sosial atau data PIC melebihi batas karakter.';
        } else {
            $draft['name'] = $name;
            $draft['type_or_industry_id'] = $typeOrInd;
            $draft['description'] = $desc;
            $draft['location'] = $location;
            $draft['website'] = $website;
            $draft['social_media'] = $social;
            $draft['pic_name'] = $picName;
            $draft['pic_contact'] = $picContact;
            $draft['show_contact'] = $showContact;
            $_SESSION['reg_draft'] = $draft;
            header('Location: register.php?step=3', true, 303);
            exit;
        }
        $step = 2;
    } elseif ($postStep === 3) {
        if (empty($draft['email']) || empty($draft['password_hash']) || empty($draft['name']) || empty($draft['type_or_industry_id'])) {
            header('Location: register.php?step=1', true, 303);
            exit;
        }
        $isCmpReg = $draft['role'] === 'COMPANY';
        $activeA = array_map('intval', array_column(
            $isCmpReg
                ? db_fetch_all('SELECT interest_id AS id FROM sponsorship_interest WHERE is_active = 1')
                : db_fetch_all('SELECT category_id AS id FROM event_category WHERE is_active = 1'),
            'id'
        ));
        $activeB = array_map('intval', array_column(
            $isCmpReg
                ? db_fetch_all('SELECT objective_id AS id FROM sponsorship_objective WHERE is_active = 1')
                : db_fetch_all('SELECT audience_id AS id FROM target_audience WHERE is_active = 1'),
            'id'
        ));

        $prefA = [];
        $badA = false;
        foreach ((array)($_POST['pref_a'] ?? []) as $item) {
            $id = parse_strict_nonneg_int($item, 999999999);
            if ($id === null || $id <= 0 || !in_array($id, $activeA, true)) {
                $badA = true;
            } elseif (!in_array($id, $prefA, true)) {
                $prefA[] = $id;
            }
        }
        $prefB = [];
        $badB = false;
        foreach ((array)($_POST['pref_b'] ?? []) as $item) {
            $id = parse_strict_nonneg_int($item, 999999999);
            if ($id === null || $id <= 0 || !in_array($id, $activeB, true)) {
                $badB = true;
            } elseif (!in_array($id, $prefB, true)) {
                $prefB[] = $id;
            }
        }

        if ($badA || $badB) {
            $error = 'Terdapat pilihan preferensi yang tidak valid atau sudah nonaktif.';
            $step = 3;
        } elseif (count($prefA) < 3 || count($prefB) < 2) {
            $error = $isCmpReg
                ? 'Company wajib memilih minimal 3 Sponsorship Interests dan 2 Sponsorship Objectives.'
                : 'Event Organizer wajib memilih minimal 3 Event Categories dan 2 Target Audiences.';
            $step = 3;
        } else {
            try {
                // Transaksi atomik: simpan user_account, profil EO/Company, dan preferensi sekaligus.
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
                    'Pendaftaran berhasil! Akun berstatus PENDING review Admin (mode explore aktif).',
                    303
                );
            } catch (mysqli_sql_exception $e) {
                app_log_error('db', 'register_step3', $e->getMessage());
                $error = ((int)$e->getCode() === 1062)
                    ? 'Email tersebut sudah terdaftar. Silakan kembali ke Langkah 1 dan gunakan email lain.'
                    : 'Gagal menyelesaikan pendaftaran. Silakan periksa data lalu coba lagi.';
                $step = 3;
            } catch (Throwable $e) {
                app_log_error('db', 'register_step3', $e->getMessage());
                $error = 'Gagal menyelesaikan pendaftaran. Silakan coba lagi.';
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

$pageTitle = match ($step) { 2 => 'Info dasar', 3 => 'Preferensi', default => 'Buat akun' } . ' · Daftar · SponSort';
$bodyClass = 'auth-body';
require __DIR__ . '/includes/header.php';
$isCmpDraft = $draft['role'] === 'COMPANY';
$roleWord = $isCmpDraft ? 'Company' : 'Event Organizer';
?>

<header class="public-top">
  <?= brand_logo('index.php') ?>
  <nav aria-label="Akun">
    <a href="login.php" class="btn btn-light btn-sm">Masuk</a>
  </nav>
</header>

<main class="auth-wrap" id="konten">
  <div class="auth-shell onboarding">
    <section class="auth-form wide" aria-labelledby="judulDaftar">
      <div class="stepper" aria-label="Langkah <?= $step ?> dari 3">
        <span class="stepper-label">Langkah <?= $step ?> dari 3</span>
        <div class="stepper-bars" style="grid-template-columns:repeat(3,1fr)" aria-hidden="true">
          <?php for ($i = 1; $i <= 3; $i++): ?><span class="<?= $i <= $step ? 'on' : '' ?>"></span><?php endfor; ?>
        </div>
      </div>

      <?php if ($step > 1): ?>
        <a href="register.php?step=<?= $step - 1 ?>" class="back-link"><?= icon('arrow-left', 20) ?>Kembali</a>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert-banner alert-danger" role="alert"><div><?= icon('alert', 20) ?> <?= e($error) ?></div></div>
      <?php endif; ?>

      <?php if ($step === 1): ?>
        <div>
          <h1 id="judulDaftar">Buat akun <em>SponSort</em></h1>
          <p class="muted mt-8">Pilih peran kamu, lalu isi email dan password.</p>
        </div>
        <form method="post" action="register.php?step=1" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="1" />
          <fieldset class="stack" style="border:0;padding:0;margin:0">
            <legend class="sr-only">Daftar sebagai</legend>
            <div class="role-choice-grid">
              <label class="role-choice">
                <input type="radio" name="role" value="EO" <?= $draft['role'] === 'EO' ? 'checked' : '' ?> />
                <b>Event Organizer</b>
                <span>Buat Event, cari Company, dan kirim proposal PDF.</span>
              </label>
              <label class="role-choice">
                <input type="radio" name="role" value="COMPANY" <?= $draft['role'] === 'COMPANY' ? 'checked' : '' ?> />
                <b>Company</b>
                <span>Temukan Event yang cocok dan tinjau proposal masuk.</span>
              </label>
            </div>
          </fieldset>
          <div class="field">
            <label for="regEmail">Email</label>
            <input type="email" id="regEmail" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? $draft['email']) ?>" placeholder="tim@organisasi.id" />
          </div>
          <div class="form-grid">
            <div class="field">
              <label for="regPass">Password</label>
              <input type="password" id="regPass" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" />
            </div>
            <div class="field">
              <label for="regConfirm">Ulangi password</label>
              <input type="password" id="regConfirm" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Ketik ulang password" />
            </div>
          </div>
          <button type="submit" class="btn btn-primary w-full">Lanjut</button>
        </form>
        <p class="muted text-center mb-0">Sudah punya akun? <a href="login.php" class="strong">Masuk</a></p>

      <?php elseif ($step === 2): ?>
        <div>
          <h1 id="judulDaftar">Info dasar <?= e($roleWord) ?></h1>
          <p class="muted mt-8">Lokasi cukup kota atau daerah, bukan alamat lengkap.</p>
        </div>
        <form method="post" action="register.php?step=2" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="2" />
          <div class="field">
            <label for="regName">Nama <?= $isCmpDraft ? 'Company' : 'organisasi' ?></label>
            <input type="text" id="regName" name="name" required value="<?= e($_POST['name'] ?? $draft['name']) ?>" placeholder="<?= $isCmpDraft ? 'Contoh: Lentera Media' : 'Contoh: Karya Muda Nusantara' ?>" />
          </div>
          <div class="form-grid">
            <div class="field">
              <label for="regType"><?= $isCmpDraft ? 'Industri' : 'Tipe organisasi' ?></label>
              <select id="regType" name="type_or_industry_id" required>
                <option value="">Pilih</option>
                <?php if ($isCmpDraft): ?>
                  <?php foreach ($industries as $ind): ?>
                    <option value="<?= (int)$ind['industry_id'] ?>" <?= ((int)($_POST['type_or_industry_id'] ?? $draft['type_or_industry_id']) === (int)$ind['industry_id']) ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
                  <?php endforeach; ?>
                <?php else: ?>
                  <?php foreach ($orgTypes as $ot): ?>
                    <option value="<?= (int)$ot['organization_type_id'] ?>" <?= ((int)($_POST['type_or_industry_id'] ?? $draft['type_or_industry_id']) === (int)$ot['organization_type_id']) ? 'selected' : '' ?>><?= e($ot['name']) ?></option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
            <div class="field">
              <label for="regCity">Kota</label>
              <input type="text" id="regCity" name="location" list="citySuggestions" required value="<?= e($_POST['location'] ?? $draft['location']) ?>" placeholder="Jakarta" />
              <datalist id="citySuggestions">
                <?php foreach (CITY_OPTIONS as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
              </datalist>
            </div>
          </div>
          <div class="field">
            <label for="regDesc">Deskripsi singkat</label>
            <textarea id="regDesc" name="description" rows="3" required placeholder="Fokus kegiatan, nilai brand, atau jenis Event yang biasa dijalankan"><?= e($_POST['description'] ?? $draft['description']) ?></textarea>
          </div>

          <div class="form-section">
            <h2 class="mb-0" style="font-size:18px">Kontak dan tautan <span class="muted" style="font-weight:400">(opsional)</span></h2>
            <div class="form-grid mt-12">
              <div class="field">
                <label for="regWeb">Website</label>
                <input type="url" id="regWeb" name="website" value="<?= e($_POST['website'] ?? $draft['website']) ?>" placeholder="https://" />
              </div>
              <div class="field">
                <label for="regSocial">Media sosial</label>
                <input type="text" id="regSocial" name="social_media" value="<?= e($_POST['social_media'] ?? $draft['social_media']) ?>" placeholder="@akun_resmi" />
              </div>
              <div class="field">
                <label for="regPic">Nama PIC</label>
                <input type="text" id="regPic" name="pic_name" value="<?= e($_POST['pic_name'] ?? $draft['pic_name']) ?>" placeholder="Nama penanggung jawab" />
              </div>
              <div class="field">
                <label for="regPicC">Kontak PIC</label>
                <input type="text" id="regPicC" name="pic_contact" value="<?= e($_POST['pic_contact'] ?? $draft['pic_contact']) ?>" placeholder="Email atau WhatsApp" />
              </div>
            </div>
            <label class="checkbox-inline mt-8">
              <input type="checkbox" name="show_contact" value="1" <?= !empty($_POST['show_contact'] ?? $draft['show_contact']) ? 'checked' : '' ?> />
              <span>Tampilkan nama dan kontak PIC di profil</span>
            </label>
          </div>
          <button type="submit" class="btn btn-primary w-full">Lanjut</button>
        </form>

      <?php else: ?>
        <?php
          $isCmp = $isCmpDraft;
          $listA = $isCmp ? $interests : $categories;
          $keyA = $isCmp ? 'interest_id' : 'category_id';
          $labelA = $isCmp ? 'Minat sponsorship' : 'Kategori Event';
          $listB = $isCmp ? $objectives : $audiences;
          $keyB = $isCmp ? 'objective_id' : 'audience_id';
          $labelB = $isCmp ? 'Tujuan sponsorship' : 'Target audiens';
          $selA = array_map('intval', (array)($_POST['pref_a'] ?? []));
          $selB = array_map('intval', (array)($_POST['pref_b'] ?? []));
        ?>
        <div>
          <h1 id="judulDaftar">Preferensi <?= e($roleWord) ?></h1>
          <p class="muted mt-8">Dipakai untuk mencocokkan <?= $isCmp ? 'Event' : 'Company' ?> yang relevan. Bisa diubah nanti.</p>
        </div>
        <form method="post" action="register.php?step=3" class="stack" id="prefForm">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="3" />
          <fieldset class="field" style="border:0;padding:0;margin:0" aria-labelledby="lblPrefA">
            <div class="space-between">
              <span class="label" id="lblPrefA" style="font-size:15px;font-weight:500"><?= e($labelA) ?>, pilih minimal 3</span>
              <span class="pill pill-xs" id="countPrefA" aria-live="polite">0 / 3 min</span>
            </div>
            <div class="chip-check-grid mt-8">
              <?php foreach ($listA as $item): $id = (int)$item[$keyA]; ?>
                <label class="chip-check">
                  <input type="checkbox" name="pref_a[]" value="<?= $id ?>" data-group="prefA" <?= in_array($id, $selA, true) ? 'checked' : '' ?> />
                  <span><?= e($item['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <fieldset class="field" style="border:0;padding:0;margin:0" aria-labelledby="lblPrefB">
            <div class="space-between">
              <span class="label" id="lblPrefB" style="font-size:15px;font-weight:500"><?= e($labelB) ?>, pilih minimal 2</span>
              <span class="pill pill-xs" id="countPrefB" aria-live="polite">0 / 2 min</span>
            </div>
            <div class="chip-check-grid mt-8">
              <?php foreach ($listB as $item): $id = (int)$item[$keyB]; ?>
                <label class="chip-check">
                  <input type="checkbox" name="pref_b[]" value="<?= $id ?>" data-group="prefB" <?= in_array($id, $selB, true) ? 'checked' : '' ?> />
                  <span><?= e($item['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <button type="submit" class="btn btn-primary w-full">Selesaikan Pendaftaran</button>
        </form>
      <?php endif; ?>
    </section>

    <aside class="auth-panel" aria-label="<?= $step === 1 ? 'Yang perlu disiapkan' : 'Pratinjau profil' ?>">
      <?php if ($step === 1): ?>
        <h2>Siapkan ini sebelum mulai</h2>
        <div class="mini">
          <div class="mini-row"><?= icon('mail', 20, 'text-primary') ?><div><b>Email organisasi</b><span>Dipakai untuk masuk dan notifikasi</span></div></div>
          <div class="mini-row"><?= icon('building', 20, 'text-primary') ?><div><b>Nama dan kota</b><span>Cukup kota, bukan alamat lengkap</span></div></div>
          <div class="mini-row"><?= icon('sliders', 20, 'text-primary') ?><div><b>Preferensi</b><span>Minimal 3 kategori dan 2 audiens atau tujuan</span></div></div>
          <div class="mini-row"><?= icon('shield-check', 20, 'text-primary') ?><div><b>Verifikasi Admin</b><span>Fitur penuh terbuka setelah akun diverifikasi</span></div></div>
        </div>
      <?php else: ?>
        <h2>Pratinjau profil</h2>
        <p>Seperti inilah profil kamu terlihat oleh <?= $isCmpDraft ? 'Event Organizer' : 'Company' ?>.</p>
        <div class="mini">
          <div class="mini-row">
            <?= entity_avatar($draft['name'] !== '' ? $draft['name'] : $roleWord, null, 'md') ?>
            <div><b><?= e($draft['name'] !== '' ? $draft['name'] : 'Nama ' . $roleWord) ?></b><span><?= e($roleWord) ?> · <?= e($draft['location'] ?: 'Kota') ?></span></div>
          </div>
          <p style="color:var(--app-muted);font-size:14px;margin:0"><?= e($draft['description'] !== '' ? mb_strimwidth($draft['description'], 0, 160, '…') : 'Deskripsi singkat muncul di sini.') ?></p>
          <?= status_badge('PENDING') ?>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
