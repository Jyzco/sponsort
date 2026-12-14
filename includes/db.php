<?php
// Semua query lewat fungsi di sini menggunakan prepared statement untuk mencegah SQL injection.
require_once __DIR__ . '/config.php';

// Tampilkan respons JSON atau HTML ramah jika MySQL/MariaDB belum terhubung.
function render_db_unavailable_response(): never
{
    if (!headers_sent()) {
        http_response_code(503);
    }
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
    if (str_contains($script, 'api/action.php') || str_contains($accept, 'application/json')) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'error' => 'Database belum terhubung. Pastikan MySQL di XAMPP aktif dan database sudah diimpor.']);
        exit;
    }
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    $dbName = htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Database Belum Terhubung - SponSort</title>'
        . '<style>body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:#FBFCFF;color:#081F5C;display:grid;place-items:center;min-height:100vh;padding:24px;}'
        . 'main{max-width:540px;background:#fff;border:1px solid #D9E2F5;border-radius:16px;padding:28px;box-shadow:0 10px 30px rgba(8,31,92,.08);}'
        . 'h1{margin:0 0 10px;font-size:1.35rem;line-height:1.3;}p,li{color:#334155;line-height:1.6;font-size:.95rem;}'
        . 'ol{margin:0 0 16px;padding-left:20px;}li{margin:6px 0;}'
        . 'code{background:#EEF3FF;color:#081F5C;padding:2px 6px;border-radius:6px;font-size:.88em;}'
        . 'a.btn{display:inline-block;background:#081F5C;color:#fff;text-decoration:none;font-weight:600;padding:10px 18px;border-radius:10px;font-size:.92rem;}'
        . '</style></head><body><main>'
        . '<h1>Database Belum Terhubung</h1>'
        . '<p>SponSort tidak dapat terhubung ke MySQL/MariaDB. Pastikan langkah berikut sudah dijalankan:</p><ol>'
        . '<li>Layanan <strong>MySQL</strong> sudah aktif di XAMPP Control Panel.</li>'
        . '<li>File <code>database/sponsort_export.sql</code> sudah diimpor lewat phpMyAdmin sehingga database <code>' . $dbName . '</code> tersedia.</li>'
        . '<li>Host, port, username, dan password di <code>includes/config.php</code> sesuai dengan pengaturan XAMPP.</li>'
        . '</ol><a class="btn" href="index.php">Coba Muat Ulang</a>'
        . '</main></body></html>';
    exit;
}

// Koneksi singleton mysqli (XAMPP lokal maupun Cloud MySQL via SSL/TLS) dengan charset utf8mb4.
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        if (DB_SSL) {
            $conn = mysqli_init();
            if (!$conn) {
                throw new RuntimeException('Gagal menginisialisasi koneksi MySQLi.');
            }
            $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
            $flags = MYSQLI_CLIENT_SSL;
            if (DB_SSL_CA !== '') {
                $caPath = DB_SSL_CA;
                if (str_contains($caPath, 'BEGIN CERTIFICATE')) {
                    $tmpCa = sys_get_temp_dir() . '/sponsort-db-ca.pem';
                    if (!is_file($tmpCa) || hash_file('sha256', $tmpCa) !== hash('sha256', $caPath)) {
                        file_put_contents($tmpCa, $caPath);
                    }
                    $caPath = $tmpCa;
                }
                if (is_file($caPath)) {
                    $conn->ssl_set(null, null, $caPath, null, null);
                    $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
                }
            } else {
                $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                }
            }
            $conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT, null, $flags);
        } else {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        }
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (mysqli_sql_exception $e) {
        error_log('[SponSort DB] Connection failed: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        $conn = null;
        render_db_unavailable_response();
    }
}

function db_query(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function db_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_query($sql, $types, $params);
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function db_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_query($sql, $types, $params);
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_query($sql, $types, $params);
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function db_insert(string $sql, string $types = '', array $params = []): int
{
    $conn = db();
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $id = (int)$conn->insert_id;
    $stmt->close();
    return $id;
}

/** Menjalankan operasi tulis dalam transaksi database atomik (commit/rollback otomatis). */
function db_transaction(callable $fn)
{
    $conn = db();
    $conn->begin_transaction();
    try {
        $result = $fn($conn);
        $conn->commit();
        return $result;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
