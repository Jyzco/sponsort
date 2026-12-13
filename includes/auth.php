<?php
/**
 * Manajemen sesi, proteksi CSRF, dan otorisasi berbasis role (EO, COMPANY, ADMIN).
 */
require_once __DIR__ . '/db.php';

/** Memulai PHP session dengan cookie HttpOnly dan SameSite=Lax. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (PHP_SAPI !== 'cli') {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

start_secure_session();


function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}


function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return is_string($submitted) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $submitted);
}


function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        die('Sesi atau token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.');
    }
}


/** Mencatat session login dan meregenerasi session ID untuk mencegah session fixation. */
function login_user(int $userId, string $role): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = $role;
    $_SESSION['login_at'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function current_user(bool $refresh = false): ?array
{
    static $cached = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    if ($cached !== null && !$refresh) {
        return $cached;
    }

    $uid = (int)$_SESSION['user_id'];
    $user = db_fetch_one(
        'SELECT user_id, email, role, is_active, verification_status, verified_at, rejection_reason, display_name, created_at
         FROM user_account WHERE user_id = ? LIMIT 1',
        'i',
        [$uid]
    );

    if (!$user || (int)$user['is_active'] !== 1) {
        logout_user();
        return null;
    }

    if ($user['role'] === 'EO') {
        $profile = db_fetch_one(
            'SELECT eo.*, ot.name AS organization_type_name
             FROM event_organizer eo
             JOIN organization_type ot ON ot.organization_type_id = eo.organization_type_id
             WHERE eo.user_id = ? LIMIT 1',
            'i',
            [$uid]
        );
        $user['profile'] = $profile;
        $user['name'] = $profile['name'] ?? $user['email'];
        $user['location'] = $profile['location'] ?? '';
        $user['avatar_color'] = $profile['avatar_color'] ?? 'blue';
    } elseif ($user['role'] === 'COMPANY') {
        $profile = db_fetch_one(
            'SELECT c.*, i.name AS industry_name
             FROM company c
             JOIN industry i ON i.industry_id = c.industry_id
             WHERE c.user_id = ? LIMIT 1',
            'i',
            [$uid]
        );
        $user['profile'] = $profile;
        $user['name'] = $profile['name'] ?? $user['email'];
        $user['location'] = $profile['location'] ?? '';
        $user['avatar_color'] = $profile['avatar_color'] ?? 'green';
    } else {
        $user['profile'] = null;
        $user['name'] = $user['display_name'] ?: 'Admin Verifikasi SponSort';
        $user['location'] = 'Indonesia';
        $user['avatar_color'] = 'indigo';
    }

    $cached = $user;
    return $cached;
}

function role_workspace_url(string $role): string
{
    return match ($role) {
        'EO' => 'eo.php',
        'COMPANY' => 'company.php',
        'ADMIN' => 'admin.php',
        default => 'login.php',
    };
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

/** Memastikan pengguna sudah login dan memiliki role yang diizinkan pada halaman ini. */
function require_role(string|array $roles): array
{
    $user = require_login();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowed, true)) {
        header('Location: ' . role_workspace_url($user['role']));
        exit;
    }
    return $user;
}

function is_verified_user(?array $user): bool
{
    return $user !== null && ($user['verification_status'] ?? '') === 'VERIFIED';
}
