<?php
// Controller workspace Admin: verifikasi akun dan CRUD master data.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_role('ADMIN');
$uid = (int)$user['user_id'];
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'verifications', 'master_data', 'data_management'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

// Daftar tabel lookup yang diizinkan untuk CRUD Master Data Admin.
$lookupMap = [
    'industry' => ['pk' => 'industry_id', 'label' => 'Industri Perusahaan'],
    'organization_type' => ['pk' => 'organization_type_id', 'label' => 'Tipe Organisasi EO'],
    'event_category' => ['pk' => 'category_id', 'label' => 'Kategori Event'],
    'target_audience' => ['pk' => 'audience_id', 'label' => 'Target Audiens'],
    'sponsorship_interest' => ['pk' => 'interest_id', 'label' => 'Sponsorship Interest'],
    'sponsorship_objective' => ['pk' => 'objective_id', 'label' => 'Sponsorship Objective'],
];

if (is_post_max_size_exceeded()) {
    http_response_code(413);
    redirect_with_flash('admin.php?tab=' . $tab, 'danger', 'Ukuran request melebihi batas server.', 303);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    // Tangani aksi verifikasi akun, toggle aktif user, dan master data.
    try {
        if ($action === 'verify_account') {
            $targetId = parse_strict_nonneg_int($_POST['user_id'] ?? '0', 999999999) ?? 0;
            $decision = (string)($_POST['decision'] ?? '');
            $reason = trim((string)($_POST['rejection_reason'] ?? ''));
            if (!in_array($decision, ['VERIFIED', 'REJECTED'], true)) {
                throw new RuntimeException('Keputusan verifikasi tidak valid.');
            }
            if ($decision === 'REJECTED' && $reason === '') {
                throw new RuntimeException('Alasan penolakan wajib diisi.');
            }
            if (mb_strlen($reason) > 500) {
                throw new RuntimeException('Alasan penolakan maksimal 500 karakter.');
            }
            $target = db_fetch_one('SELECT user_id, role FROM user_account WHERE user_id = ? AND role <> "ADMIN"', 'i', [$targetId]);
            if (!$target) throw new RuntimeException('Akun pengguna tidak ditemukan.');

            db_exec(
                'UPDATE user_account SET verification_status = ?, verified_by_admin_id = ?, verified_at = NOW(), rejection_reason = ? WHERE user_id = ?',
                'sisi',
                [$decision, $uid, $decision === 'REJECTED' ? $reason : null, $targetId]
            );
            redirect_with_flash('admin.php?tab=verifications', 'success', 'Status verifikasi akun berhasil diperbarui menjadi ' . $decision . '.', 303);
        }

        if ($action === 'toggle_active') {
            $targetId = parse_strict_nonneg_int($_POST['user_id'] ?? '0', 999999999) ?? 0;
            $target = db_fetch_one('SELECT user_id, is_active FROM user_account WHERE user_id = ? AND role <> "ADMIN"', 'i', [$targetId]);
            if (!$target) throw new RuntimeException('Akun tidak ditemukan.');
            $nextState = (int)$target['is_active'] === 1 ? 0 : 1;
            db_exec('UPDATE user_account SET is_active = ? WHERE user_id = ?', 'ii', [$nextState, $targetId]);
            redirect_with_flash('admin.php?tab=verifications', 'success', 'Status aktif akun diperbarui.', 303);
        }

        if ($action === 'add_lookup') {
            $table = (string)($_POST['table'] ?? '');
            $name = trim((string)($_POST['name'] ?? ''));
            if (!isset($lookupMap[$table]) || $name === '') {
                throw new RuntimeException('Tabel atau nama master data tidak valid.');
            }
            if (mb_strlen($name) > 250) {
                throw new RuntimeException('Nama master data maksimal 250 karakter.');
            }
            try {
                db_exec("INSERT INTO `$table` (`name`, `is_active`) VALUES (?, 1)", 's', [$name]);
            } catch (mysqli_sql_exception $sqlErr) {
                if ((int)$sqlErr->getCode() === 1062) {
                    throw new RuntimeException('Data "' . $name . '" sudah ada pada ' . $lookupMap[$table]['label'] . '.');
                }
                throw $sqlErr;
            }
            redirect_with_flash('admin.php?tab=master_data', 'success', 'Data "' . $name . '" ditambahkan ke ' . $lookupMap[$table]['label'] . '.', 303);
        }

        if ($action === 'toggle_lookup') {
            $table = (string)($_POST['table'] ?? '');
            $id = parse_strict_nonneg_int($_POST['item_id'] ?? '0', 999999999) ?? 0;
            if (!isset($lookupMap[$table]) || $id <= 0) {
                throw new RuntimeException('Item master data tidak valid.');
            }
            $pk = $lookupMap[$table]['pk'];
            $affected = db_exec("UPDATE `$table` SET is_active = 1 - is_active WHERE `$pk` = ?", 'i', [$id]);
            if ($affected !== 1) {
                throw new RuntimeException('Item master data tidak ditemukan.');
            }
            redirect_with_flash('admin.php?tab=master_data', 'success', 'Status item master data diperbarui.', 303);
        }
    } catch (RuntimeException $e) {
        redirect_with_flash('admin.php?tab=' . $tab, 'danger', $e->getMessage(), 303);
    } catch (Throwable $e) {
        app_log_error('admin', $action, $e->getMessage());
        redirect_with_flash('admin.php?tab=' . $tab, 'danger', 'Terjadi gangguan saat memproses aksi Admin. Silakan coba lagi.', 303);
    }
}

$tabTitles = ['dashboard' => 'Ringkasan Admin', 'verifications' => 'Verifikasi Akun', 'master_data' => 'Master Data', 'data_management' => 'Data Management'];
$pageTitle = ($tabTitles[$tab] ?? 'Admin') . ' · SponSort';
$bodyClass = 'role-admin';
$isWorkspace = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';

require __DIR__ . '/views/admin/' . $tab . '.php';

require __DIR__ . '/includes/footer.php';
