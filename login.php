<?php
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
            redirect_with_flash(role_workspace_url($u['role']), 'success', 'Selamat datang kembali di SponSort!');
        }
    }
}

$pageTitle = 'SponSort · Masuk ke Workspace';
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
      <a href="index.php" class="btn btn-ghost-light btn-sm">Beranda</a>
      <a href="register.php" class="btn btn-primary btn-sm">Daftar Akun Baru</a>
    </div>
  </header>

  <div class="portal-grid">
    <div class="portal-info">
      <span class="eyebrow-pill">AKSES MULTI-PERAN TERINTEGRASI</span>
      <h1 class="mt-14">Masuk sebagai Perusahaan, Event Organizer, atau Admin</h1>
      <p style="color:#D0E3FF">
        Gunakan formulir login di samping atau klik salah satu <strong>Akun Demo Siap Pakai</strong> di bawah ini untuk langsung menguji seluruh alur kerja SponSort.
      </p>

      <div class="demo-accounts-grid mt-22">
        <div class="demo-card">
          <div class="space-between">
            <span class="pill pill-info pill-xs">EVENT ORGANIZER (EO)</span>
            <span class="mono small" style="color:#D0E3FF">VERIFIED</span>
          </div>
          <strong class="mt-8" style="display:block">Northstar Collective</strong>
          <div class="mono small mt-4">Email: eo@northstar.id</div>
          <div class="mono small">Pass: password123</div>
          <p class="small mt-8 mb-12" style="color:#D0E3FF">Kelola event, cari perusahaan sponsor, kirim proposal PDF, setujui izin Partner Kami, dan chat terenkripsi.</p>
          <button type="button" class="btn btn-primary btn-sm w-full" onclick="demoLogin('eo@northstar.id', 'password123')">Login Cepat sebagai EO</button>
        </div>

        <div class="demo-card">
          <div class="space-between">
            <span class="pill pill-accepted pill-xs">PERUSAHAAN / SPONSOR</span>
            <span class="mono small" style="color:#D0E3FF">VERIFIED</span>
          </div>
          <strong class="mt-8" style="display:block">Verdant Labs</strong>
          <div class="mono small mt-4">Email: company@verdant.id</div>
          <div class="mono small">Pass: password123</div>
          <p class="small mt-8 mb-12" style="color:#D0E3FF">Lihat rekomendasi event, simpan event privat, klik I'm Interested, tinjau proposal PDF (NEW &rarr; IN_REVIEW), Accept/Reject, dan Partner Kami.</p>
          <button type="button" class="btn btn-teal btn-sm w-full" onclick="demoLogin('company@verdant.id', 'password123')">Login Cepat sebagai Perusahaan</button>
        </div>

        <div class="demo-card">
          <div class="space-between">
            <span class="pill pill-review pill-xs">ADMIN VERIFIKASI</span>
            <span class="mono small" style="color:#D0E3FF">MODERATOR</span>
          </div>
          <strong class="mt-8" style="display:block">Tim Verifikasi SponSort</strong>
          <div class="mono small mt-4">Email: admin@sponsort.id</div>
          <div class="mono small">Pass: password123</div>
          <p class="small mt-8 mb-12" style="color:#D0E3FF">Verifikasi akun PENDING (Soluna Foods / pendaftar baru), kelola master data lookup, dan monitor 24 tabel database.</p>
          <button type="button" class="btn btn-ghost-light btn-sm w-full" onclick="demoLogin('admin@sponsort.id', 'password123')">Login Cepat sebagai Admin</button>
        </div>

        <div class="demo-card">
          <div class="space-between">
            <span class="pill pill-review pill-xs">PERUSAHAAN PENDING</span>
            <span class="mono small" style="color:#D0E3FF">EXPLORE MODE</span>
          </div>
          <strong class="mt-8" style="display:block">Soluna Foods</strong>
          <div class="mono small mt-4">Email: company@solunafoods.id</div>
          <div class="mono small">Pass: password123</div>
          <p class="small mt-8 mb-12" style="color:#D0E3FF">Uji pembatasan akun sebelum diverifikasi Admin (hanya dapat melihat direktori publik).</p>
          <button type="button" class="btn btn-ghost-light btn-sm w-full" onclick="demoLogin('company@solunafoods.id', 'password123')">Uji Akun Pending</button>
        </div>
      </div>
    </div>

    <div class="portal-card">
      <h2>Masuk ke SponSort</h2>
      <p class="small muted">Masukkan email dan kata sandi akun Anda.</p>

      <?php if ($error !== ''): ?>
        <div class="alert-banner alert-danger mb-16"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" id="loginForm" class="stack">
        <?= csrf_field() ?>
        <div class="field">
          <label for="loginEmail">Email Akun</label>
          <input type="email" id="loginEmail" name="email" required placeholder="nama@organisasi.id" value="<?= e($_POST['email'] ?? '') ?>" />
        </div>
        <div class="field">
          <label for="loginPassword">Kata Sandi</label>
          <input type="password" id="loginPassword" name="password" required placeholder="Masukkan kata sandi" />
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full">Masuk ke Workspace</button>
      </form>

      <div class="divider"></div>
      <p class="small muted text-center mb-0">
        Belum punya akun EO atau Perusahaan? <a href="register.php" class="strong text-primary">Daftar Sekarang (3 Langkah)</a>
      </p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
