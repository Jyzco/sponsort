<?php
/**
 * Lapisan koneksi dan helper query database MySQLi.
 * Seluruh query berparameter menggunakan prepared statements untuk mencegah SQL injection.
 */
require_once __DIR__ . '/config.php';

/** Mengembalikan koneksi singleton MySQLi (lokal XAMPP maupun Cloud MySQL via SSL/TLS) dengan charset utf8mb4. */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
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
