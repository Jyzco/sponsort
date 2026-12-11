<?php
/**
 * SponSort Application Configuration
 */

define('APP_NAME', 'SponSort');
define('APP_TAGLINE', 'Sort The SponSort and Make It Short');

// Database configuration (TCP 127.0.0.1:3306 for reliable MariaDB/MySQLi connection)
define('DB_HOST', getenv('SPONSORT_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int)(getenv('SPONSORT_DB_PORT') ?: 3306));
define('DB_USER', getenv('SPONSORT_DB_USER') ?: 'root');
define('DB_PASS', getenv('SPONSORT_DB_PASS') ?: '');
define('DB_NAME', getenv('SPONSORT_DB_NAME') ?: 'sponsort_db');

// End-to-End / At-Rest Chat Encryption Key (AES-256-GCM)
// Note: Admin never accesses decrypted message content in UI or queries.
define('CHAT_ENC_KEY', getenv('SPONSORT_CHAT_KEY') ?: 'sponsort-e2ee-master-secret-key-2026-binus-isad');

// Upload directories
define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_PROPOSALS_DIR', ROOT_DIR . '/assets/uploads/proposals');
define('UPLOAD_LOGOS_DIR', ROOT_DIR . '/assets/uploads/logos');
define('MAX_PDF_BYTES', 5 * 1024 * 1024); // 5 MB
define('MAX_LOGO_BYTES', 2 * 1024 * 1024); // 2 MB

// SDG Goals supported across platform
define('SDG_GOALS', [
    'SDG 8: Decent Work & Economic Growth',
    'SDG 17: Partnerships for the Goals',
    'SDG 4: Quality Education',
    'SDG 12: Responsible Consumption & Production',
    'SDG 3: Good Health & Well-being',
    'SDG 5: Gender Equality',
]);

// Indonesian major cities for quick filter & suggestions (BR-16: kota/daerah only)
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
