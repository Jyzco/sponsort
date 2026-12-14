<?php
// Manajemen sesi aman, proteksi CSRF, form token anti-duplikasi, dan guard role.
require_once __DIR__ . '/db.php';

// Penyimpanan session terenkripsi AES-256-GCM berbasis cookie HttpOnly khusus runtime serverless Vercel.
final class SponSortCookieSessionHandler implements SessionHandlerInterface
{
    private const COOKIE_NAME = 'SPONSORT_SESS';
    private const TTL_SECONDS = 86400;

    private ?string $pendingData = null;
    private string $initialHash = '';
    private bool $hadCookie = false;
    private bool $destroyed = false;

    private function key(): string
    {
        $secret = CHAT_ENC_KEY !== '' ? CHAT_ENC_KEY : (DB_PASS . '|' . DB_USER . '|sponsort-session');
        return hash('sha256', $secret . '|session-v1', true);
    }

    private function b64uEncode(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private function b64uDecode(string $str): string|false
    {
        $pad = strlen($str) % 4;
        if ($pad > 0) {
            $str .= str_repeat('=', 4 - $pad);
        }
        return base64_decode(strtr($str, '-_', '+/'), true);
    }

    private function encryptPayload(string $sessionData): string
    {
        $payload = json_encode(['exp' => time() + self::TTL_SECONDS, 'd' => $sessionData], JSON_UNESCAPED_UNICODE);
        if ($payload === false || !extension_loaded('openssl')) {
            return '';
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($payload, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag, 'sponsort-sess-v1');
        if ($cipher === false || $tag === '') {
            return '';
        }
        return $this->b64uEncode($iv . $tag . $cipher);
    }

    private function decryptPayload(string $cookieVal): ?string
    {
        if ($cookieVal === '' || !extension_loaded('openssl')) {
            return null;
        }
        $raw = $this->b64uDecode($cookieVal);
        if ($raw === false || strlen($raw) < 28) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $json = openssl_decrypt($cipher, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag, 'sponsort-sess-v1');
        if ($json === false) {
            return null;
        }
        $parsed = json_decode($json, true);
        if (!is_array($parsed) || !isset($parsed['exp'], $parsed['d']) || (int)$parsed['exp'] < time()) {
            return null;
        }
        return is_string($parsed['d']) ? $parsed['d'] : null;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if (headers_sent()) {
            return true;
        }
        $cookieOpts = [
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        if ($this->destroyed || ($this->pendingData === '' && $this->hadCookie)) {
            setcookie(self::COOKIE_NAME, '', array_merge($cookieOpts, ['expires' => time() - 42000]));
            $this->hadCookie = false;
            return true;
        }
        if ($this->pendingData !== null && ($this->pendingData !== '' || $this->hadCookie) && hash('sha256', $this->pendingData) !== $this->initialHash) {
            $enc = $this->encryptPayload($this->pendingData);
            if ($enc !== '') {
                setcookie(self::COOKIE_NAME, $enc, array_merge($cookieOpts, ['expires' => time() + self::TTL_SECONDS]));
                $this->initialHash = hash('sha256', $this->pendingData);
                $this->hadCookie = true;
            }
        }
        return true;
    }

    public function read(string $id): string|false
    {
        $this->pendingData = null;
        if ($this->destroyed) {
            $this->destroyed = false;
            $this->hadCookie = false;
            $this->initialHash = hash('sha256', '');
            return '';
        }
        $rawCookie = (string)($_COOKIE[self::COOKIE_NAME] ?? '');
        $decoded = $this->decryptPayload($rawCookie);
        if ($decoded === null) {
            $this->hadCookie = $rawCookie !== '';
            $this->initialHash = hash('sha256', '');
            return '';
        }
        $this->hadCookie = true;
        $this->initialHash = hash('sha256', $decoded);
        return $decoded;
    }

    public function write(string $id, string $data): bool
    {
        $this->destroyed = false;
        $this->pendingData = $data;
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->destroyed = true;
        $this->pendingData = '';
        unset($_COOKIE[self::COOKIE_NAME]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return 0;
    }
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    if (IS_VERCEL) {
        static $handler = null;
        static $shutdownRegistered = false;
        if (ob_get_level() === 0) {
            ob_start();
        }
        if ($handler === null) {
            $handler = new SponSortCookieSessionHandler();
            ini_set('session.use_cookies', '0');
            ini_set('session.use_only_cookies', '0');
            session_set_save_handler($handler, false);
        }
        if (!$shutdownRegistered) {
            $shutdownRegistered = true;
            register_shutdown_function(static function (): void {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }
            });
        }
        session_start();
        return;
    }
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

start_secure_session();


// Hasilkan dan verifikasi token CSRF per sesi untuk form dan request AJAX.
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

// Token sekali pakai per form untuk mencegah duplikasi record saat klik ganda atau refresh.
function issue_form_token(string $scope): string
{
    $token = bin2hex(random_bytes(16));
    if (!isset($_SESSION['form_tokens'][$scope]) || !is_array($_SESSION['form_tokens'][$scope])) {
        $_SESSION['form_tokens'][$scope] = [];
    }
    $_SESSION['form_tokens'][$scope][] = $token;
    if (count($_SESSION['form_tokens'][$scope]) > 10) {
        $_SESSION['form_tokens'][$scope] = array_slice($_SESSION['form_tokens'][$scope], -10);
    }
    return $token;
}

function form_token_field(string $scope): string
{
    return '<input type="hidden" name="form_token" value="' . htmlspecialchars(issue_form_token($scope), ENT_QUOTES, 'UTF-8') . '">';
}

function peek_form_token(string $scope, ?string $token = null): bool
{
    $submitted = $token ?? ($_POST['form_token'] ?? '');
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }
    $list = $_SESSION['form_tokens'][$scope] ?? [];
    if (!is_array($list)) {
        return false;
    }
    foreach ($list as $valid) {
        if (is_string($valid) && hash_equals($valid, $submitted)) {
            return true;
        }
    }
    return false;
}

function consume_form_token(string $scope, ?string $token = null): bool
{
    $submitted = $token ?? ($_POST['form_token'] ?? '');
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }
    $list = $_SESSION['form_tokens'][$scope] ?? [];
    if (!is_array($list)) {
        return false;
    }
    foreach ($list as $idx => $valid) {
        if (is_string($valid) && hash_equals($valid, $submitted)) {
            unset($_SESSION['form_tokens'][$scope][$idx]);
            $_SESSION['form_tokens'][$scope] = array_values($_SESSION['form_tokens'][$scope]);
            return true;
        }
    }
    return false;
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

// Ambil data user aktif beserta profil EO/Company (di-cache per request).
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
        if (PHP_SAPI !== 'cli' && !empty($_COOKIE[session_name()])) {
            $_SESSION['flash'] = ['type' => 'warn', 'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.'];
        }
        header('Location: login.php', true, 303);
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
        header('Location: ' . role_workspace_url($user['role']), true, 303);
        exit;
    }
    return $user;
}

function is_verified_user(?array $user): bool
{
    return $user !== null && ($user['verification_status'] ?? '') === 'VERIFIED';
}
