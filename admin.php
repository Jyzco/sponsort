<?php
/**
 * Admin Trust, Verification, Master Data & Data Management Controller
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_role('ADMIN');
$uid = (int)$user['user_id'];
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'verifications', 'master_data', 'data_management'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

// Lookup table allowlist for Admin Master Data CRUD
$lookupMap = [
    'industry' => ['pk' => 'industry_id', 'label' => 'Industri Perusahaan'],
    'organization_type' => ['pk' => 'organization_type_id', 'label' => 'Tipe Organisasi EO'],
    'event_category' => ['pk' => 'category_id', 'label' => 'Kategori Event'],
    'target_audience' => ['pk' => 'audience_id', 'label' => 'Target Audiens'],
    'sponsorship_interest' => ['pk' => 'interest_id', 'label' => 'Sponsorship Interest'],
    'sponsorship_objective' => ['pk' => 'objective_id', 'label' => 'Sponsorship Objective'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'verify_account') {
            $targetId = (int)($_POST['user_id'] ?? 0);
            $decision = ($_POST['decision'] ?? '') === 'VERIFIED' ? 'VERIFIED' : 'REJECTED';
            $reason = mb_substr(trim((string)($_POST['rejection_reason'] ?? '')), 0, 500);
            if ($decision === 'REJECTED' && $reason === '') {
                throw new RuntimeException('Alasan penolakan wajib diisi.');
            }
            $target = db_fetch_one('SELECT user_id, role FROM user_account WHERE user_id = ? AND role <> "ADMIN"', 'i', [$targetId]);
            if (!$target) throw new RuntimeException('Akun pengguna tidak ditemukan.');

            db_exec(
                'UPDATE user_account SET verification_status = ?, verified_by_admin_id = ?, verified_at = NOW(), rejection_reason = ? WHERE user_id = ?',
                'sisi',
                [$decision, $uid, $decision === 'REJECTED' ? $reason : null, $targetId]
            );
            redirect_with_flash('admin.php?tab=verifications', 'success', 'Status verifikasi akun berhasil diperbarui menjadi ' . $decision . '.');
        }

        if ($action === 'toggle_active') {
            $targetId = (int)($_POST['user_id'] ?? 0);
            $target = db_fetch_one('SELECT user_id, is_active FROM user_account WHERE user_id = ? AND role <> "ADMIN"', 'i', [$targetId]);
            if (!$target) throw new RuntimeException('Akun tidak ditemukan.');
            $nextState = (int)$target['is_active'] === 1 ? 0 : 1;
            db_exec('UPDATE user_account SET is_active = ? WHERE user_id = ?', 'ii', [$nextState, $targetId]);
            redirect_with_flash('admin.php?tab=verifications', 'success', 'Status aktif akun diperbarui.');
        }

        if ($action === 'add_lookup') {
            $table = (string)($_POST['table'] ?? '');
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 250);
            if (!isset($lookupMap[$table]) || $name === '') {
                throw new RuntimeException('Tabel atau nama master data tidak valid.');
            }
            db_exec("INSERT INTO `$table` (`name`, `is_active`) VALUES (?, 1)", 's', [$name]);
            redirect_with_flash('admin.php?tab=master_data', 'success', 'Data "' . $name . '" ditambahkan ke ' . $lookupMap[$table]['label'] . '.');
        }

        if ($action === 'toggle_lookup') {
            $table = (string)($_POST['table'] ?? '');
            $id = (int)($_POST['item_id'] ?? 0);
            if (!isset($lookupMap[$table]) || $id <= 0) {
                throw new RuntimeException('Item master data tidak valid.');
            }
            $pk = $lookupMap[$table]['pk'];
            db_exec("UPDATE `$table` SET is_active = 1 - is_active WHERE `$pk` = ?", 'i', [$id]);
            redirect_with_flash('admin.php?tab=master_data', 'success', 'Status item master data diperbarui.');
        }
    } catch (Throwable $e) {
        redirect_with_flash('admin.php?tab=' . $tab, 'danger', $e->getMessage());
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
