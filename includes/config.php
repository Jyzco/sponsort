<?php
/**
 * Konfigurasi utama aplikasi SponSort.
 * Memuat override lokal dari includes/config.local.php (jika tersedia) atau
 * environment variables sebelum menetapkan nilai default XAMPP.
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

define('APP_NAME', 'SponSort');
define('APP_TAGLINE', 'Sort The SponSort and Make It Short');

if (!defined('DB_HOST')) define('DB_HOST', getenv('SPONSORT_DB_HOST') ?: '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', (int)(getenv('SPONSORT_DB_PORT') ?: 3306));
if (!defined('DB_USER')) define('DB_USER', getenv('SPONSORT_DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('SPONSORT_DB_PASS') ?: '');
if (!defined('DB_NAME')) define('DB_NAME', getenv('SPONSORT_DB_NAME') ?: 'sponsort_db');

// Kunci enkripsi pesan tidak disimpan hardcoded di repo; isi lewat config.local.php atau env SPONSORT_CHAT_KEY.
if (!defined('CHAT_ENC_KEY')) define('CHAT_ENC_KEY', (string)(getenv('SPONSORT_CHAT_KEY') ?: ''));
if (!defined('DB_SSL')) define('DB_SSL', in_array(strtolower((string)(getenv('SPONSORT_DB_SSL') ?: '0')), ['1', 'true', 'yes', 'required'], true));
if (!defined('DB_SSL_CA')) define('DB_SSL_CA', (string)(getenv('SPONSORT_DB_SSL_CA') ?: ''));
if (!defined('IS_VERCEL')) define('IS_VERCEL', (bool)(getenv('VERCEL') ?: getenv('VERCEL_ENV')));
if (!defined('BLOB_READ_WRITE_TOKEN')) define('BLOB_READ_WRITE_TOKEN', (string)(getenv('BLOB_READ_WRITE_TOKEN') ?: ''));
if (IS_VERCEL && PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_PROPOSALS_DIR', ROOT_DIR . '/assets/uploads/proposals');
define('UPLOAD_LOGOS_DIR', ROOT_DIR . '/assets/uploads/logos');
define('UPLOAD_EVENT_COVERS_DIR', ROOT_DIR . '/assets/uploads/event-covers');
define('MAX_PDF_BYTES', 5 * 1024 * 1024); // 5 MB
define('MAX_LOGO_BYTES', 2 * 1024 * 1024); // 2 MB
define('MAX_EVENT_COVER_BYTES', 5 * 1024 * 1024); // 5 MB

define('SDG_GOALS', [
    'SDG 8: Decent Work & Economic Growth',
    'SDG 17: Partnerships for the Goals',
    'SDG 4: Quality Education',
    'SDG 12: Responsible Consumption & Production',
    'SDG 3: Good Health & Well-being',
    'SDG 5: Gender Equality',
]);

define('CITY_OPTIONS', [
    'Jakarta',
    'Bandung',
    'Semarang',
    'Yogyakarta',
    'Surabaya',
    'Medan',
    'Bali',
    'Malang',
    'Makassar',
    'Tangerang',
    'Bekasi',
    'Depok',
    'Bogor',
]);
