<?php
// Halaman autentikasi masuk pengguna (EO, Company, dan Admin).
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        try {
            $u = db_fetch_one(
                'SELECT user_id, email, password_hash, role, is_active FROM user_account WHERE LOWER(email) = ? LIMIT 1',
                's',
                [$email]
            );
            if (!$u || !password_verify($password, $u['password_hash'])) {
                $error = 'Email atau kata sandi tidak sesuai.';
            } elseif ((int)$u['is_active'] !== 1) {
                $error = 'Akun ini sedang dinonaktifkan oleh Admin.';
            } else {
                login_user((int)$u['user_id'], $u['role']);
                redirect_with_flash(role_workspace_url($u['role']), 'success', 'Selamat datang kembali di SponSort!', 303);
            }
        } catch (Throwable $e) {
            app_log_error('auth', 'login', $e->getMessage());
            $error = 'Gagal memproses login. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Masuk · SponSort';
$bodyClass = 'auth-body';
require __DIR__ . '/includes/header.php';

// Daftar akun demo untuk pengisian cepat form login saat pengujian.
$demoAccounts = [
    ['Northstar Collective', 'Event Organizer', 'eo@northstar.id'],
    ['Verdant Labs', 'Company', 'company@verdant.id'],
    ['Admin SponSort', 'Admin verifikasi', 'admin@sponsort.id'],
    ['Soluna Foods', 'Company, menunggu verifikasi', 'company@solunafoods.id'],
];
?>

<header class="public-top">
  <?= brand_logo('index.php') ?>
  <nav aria-label="Akun">
    <a href="register.php" class="btn btn-light btn-sm">Daftar</a>
  </nav>
</header>

<main class="auth-wrap" id="konten">
  <div class="auth-shell">
    <section class="auth-form" aria-labelledby="judulMasuk">
      <div>
        <h1 id="judulMasuk">Selamat datang <em>kembali</em></h1>
        <p class="muted mt-8">Masuk untuk melanjutkan proposal dan diskusi kamu.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert-banner alert-danger" role="alert"><div><?= icon('alert', 20) ?> <?= e($error) ?></div></div>
      <?php endif; ?>

      <form method="post" action="login.php" id="loginForm" class="stack">
        <?= csrf_field() ?>
        <div class="field">
          <label for="loginEmail">Email</label>
          <input type="email" id="loginEmail" name="email" required autocomplete="email" placeholder="nama@organisasi.id" value="<?= e($_POST['email'] ?? '') ?>" />
        </div>
        <div class="field">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" required autocomplete="current-password" placeholder="Masukkan password" />
        </div>
        <button type="submit" class="btn btn-primary w-full">Masuk</button>
      </form>

      <p class="muted text-center mb-0">Belum punya akun? <a href="register.php" class="strong">Daftar</a></p>

      <div class="or-line">atau coba akun demo</div>
      <div class="demo-accounts-grid">
        <?php foreach ($demoAccounts as [$name, $role, $email]): ?>
          <button type="button" class="demo-card" onclick="demoLogin('<?= e($email) ?>', 'password123')">
            <?= entity_avatar($name) ?>
            <div><b><?= e($name) ?></b><span><?= e($role) ?></span></div>
          </button>
        <?php endforeach; ?>
      </div>
      <p class="small muted text-center mb-0">Semua akun demo memakai password dari data contoh (README).</p>
    </section>

    <aside class="auth-panel" aria-label="Sekilas SponSort">
      <h2>Proposal, status, dan diskusi di satu tempat</h2>
      <p>Lihat siapa yang sudah membuka proposal kamu dan lanjutkan pembicaraan dengan Company yang tertarik.</p>
      <div class="mini">
        <div class="mini-row">
          <?= entity_avatar('Verdant Labs') ?>
          <div><b>Verdant Labs</b><span>Nusantara Green Summit 2027</span></div>
          <?= status_badge('ACCEPTED') ?>
        </div>
        <div class="mini-row">
          <?= entity_avatar('Orbit Digital') ?>
          <div><b>Orbit Digital</b><span>Bandung AI &amp; Civic Hackathon</span></div>
          <?= status_badge('IN_REVIEW') ?>
        </div>
        <div class="mini-row">
          <?= entity_avatar('Aurora Creative Group') ?>
          <div><b>Aurora Creative Group</b><span>Dibuka 11 Nov 2026</span></div>
          <?= status_badge('NEW') ?>
        </div>
      </div>
      <div class="mini">
        <div class="mini-row"><?= icon('message', 20, 'text-primary') ?><div><b>Diskusi terbuka</b><span>Pesan terenkripsi, hanya untuk kedua pihak</span></div></div>
      </div>
    </aside>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
