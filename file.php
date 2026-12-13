<?php
// Gerbang akses file unggahan; folder uploads diblokir via .htaccess sehingga proposal privat dicek di sini.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$type = $_GET['type'] ?? '';
$allowedImageMimes = ['image/png', 'image/jpeg', 'image/webp'];

if ($type === 'logo') {
    $file = basename((string)($_GET['file'] ?? ''));
    $path = UPLOAD_LOGOS_DIR . '/' . $file;
    if ($file === '' || !is_file($path)) {
        http_response_code(404);
        exit('Logo tidak ditemukan.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($path) ?: '';
    if (!in_array($mime, $allowedImageMimes, true)) {
        http_response_code(404);
        exit('Logo tidak ditemukan.');
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    readfile($path);
    exit;
}

if ($type === 'event_cover') {
    $file = basename((string)($_GET['file'] ?? ''));
    $path = UPLOAD_EVENT_COVERS_DIR . '/' . $file;
    if ($file === '' || !is_file($path)) {
        http_response_code(404);
        exit('Foto Event tidak ditemukan.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($path) ?: '';
    if (!in_array($mime, $allowedImageMimes, true)) {
        http_response_code(404);
        exit('Foto Event tidak ditemukan.');
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    readfile($path);
    exit;
}

if ($type === 'proposal') {
    $user = require_login();
    $proposalId = (int)($_GET['id'] ?? 0);
    if ($proposalId <= 0) {
        http_response_code(400);
        exit('ID proposal tidak valid.');
    }

    $prop = db_fetch_one(
        'SELECT p.proposal_id, p.company_id, p.document_ref, p.document_name, e.eo_id
         FROM proposal p
         JOIN event e ON e.event_id = p.event_id
         WHERE p.proposal_id = ? LIMIT 1',
        'i',
        [$proposalId]
    );

    if (!$prop) {
        http_response_code(404);
        exit('Proposal tidak ditemukan.');
    }

    $uid = (int)$user['user_id'];
    $allowed = ($user['role'] === 'ADMIN')
        || ($user['role'] === 'COMPANY' && (int)$prop['company_id'] === $uid)
        || ($user['role'] === 'EO' && (int)$prop['eo_id'] === $uid);

    if (!$allowed) {
        http_response_code(403);
        exit('Akses ditolak: Dokumen proposal bersifat privat hanya untuk EO & Company terkait.');
    }

    $safeFile = basename($prop['document_ref']);
    $path = UPLOAD_PROPOSALS_DIR . '/' . $safeFile;
    if (!is_file($path)) {
        http_response_code(404);
        exit('File PDF tidak ditemukan di penyimpanan.');
    }

    $download = !empty($_GET['download']);
    $disposition = $download ? 'attachment' : 'inline';
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $prop['document_name'] ?: $safeFile);

    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

if ($type === 'sample_pdf') {
    $path = UPLOAD_PROPOSALS_DIR . '/sample-proposal-sponsort.pdf';
    if (!is_file($path)) {
        if (!is_dir(UPLOAD_PROPOSALS_DIR)) {
            mkdir(UPLOAD_PROPOSALS_DIR, 0775, true);
        }
        generate_sample_pdf($path, 'Sample Event Sponsorship Deck 2027', 'Event Organizer SponSort', 'Jakarta', 'IDR 25.000.000');
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="sample-proposal-sponsort.pdf"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

http_response_code(400);
exit('Permintaan berkas tidak dikenal.');
