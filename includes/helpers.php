<?php
// Kumpulan helper global: sanitasi HTML, format tanggal/rupiah, enkripsi chat, upload file, dan flash.
require_once __DIR__ . '/config.php';


function e(?string $str): string
{
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_rupiah(int|float|string|null $amount): string
{
    $num = (float)($amount ?? 0);
    return 'IDR ' . number_format($num, 0, ',', '.');
}

function format_date_id(?string $dateStr, bool $withTime = false): string
{
    if (!$dateStr) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $months = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];
    $m = $months[(int)date('n', $ts)] ?? date('M', $ts);
    $out = date('d', $ts) . ' ' . $m . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' · ' . date('H:i', $ts);
    }
    return $out;
}

function time_ago_id(?string $dateStr): string
{
    if (!$dateStr) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return '-';
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' mnt lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 2592000) return floor($diff / 86400) . ' hari lalu';
    return format_date_id($dateStr);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts || $parts[0] === '') return 'SP';
    if (count($parts) === 1) return strtoupper(substr($parts[0], 0, 2));
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
}

// Enkripsi pesan Discussion Room di server (AES-256-GCM); gagal tanpa fallback ke plaintext.
function encrypt_chat_body(string $plaintext, int $conversationId): string
{
    if (CHAT_ENC_KEY === '' || !extension_loaded('openssl') || !function_exists('openssl_encrypt')) {
        throw new RuntimeException('Konfigurasi enkripsi pesan belum aktif. Penyimpanan pesan dibatalkan.');
    }
    $key = hash('sha256', CHAT_ENC_KEY . '|conv:' . $conversationId, true);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'conv:' . $conversationId);
    if ($cipher === false || strlen($tag) !== 16) {
        throw new RuntimeException('Gagal mengenkripsi pesan. Penyimpanan pesan dibatalkan demi keamanan.');
    }
    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

function decrypt_chat_body(string $stored, int $conversationId): string
{
    if (!str_starts_with($stored, 'enc:v1:')) {
        return $stored;
    }
    if (CHAT_ENC_KEY === '' || !extension_loaded('openssl')) {
        return '[Kunci enkripsi belum dikonfigurasi]';
    }
    $raw = base64_decode(substr($stored, 7), true);
    if ($raw === false || strlen($raw) < 28) {
        return '[Pesan terenkripsi tidak dapat dibaca]';
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $key = hash('sha256', CHAT_ENC_KEY . '|conv:' . $conversationId, true);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'conv:' . $conversationId);
    return $plain !== false ? $plain : '[Gagal mendekripsi pesan]';
}

function calculate_profile_completion(?array $profile): array
{
    if (!$profile) {
        return ['percent' => 0, 'filled' => 0, 'total' => 5, 'missing' => []];
    }
    $fields = [
        'logo_ref' => 'Logo Organisasi',
        'website' => 'Website',
        'social_media' => 'Media Sosial',
        'pic_name' => 'Nama PIC',
        'pic_contact' => 'Kontak PIC',
    ];
    $filled = 0;
    $missing = [];
    foreach ($fields as $key => $label) {
        if (!empty(trim((string)($profile[$key] ?? '')))) {
            $filled++;
        } else {
            $missing[] = $label;
        }
    }
    $total = count($fields);
    return [
        'percent' => (int)round(($filled / $total) * 100),
        'filled' => $filled,
        'total' => $total,
        'missing' => $missing,
    ];
}

/**
 * Sistem rekomendasi berbasis aturan (Rule-Based Recommendation System, bukan AI/ML).
 * Menghitung skor kecocokan (maksimal 98) dari kesamaan lokasi, kategori event vs minat
 * Company, serta kelengkapan data target audiens.
 */
function compute_event_match_score(array $eventCats, array $eventAuds, string $eventLoc, array $companyInterestNames, string $companyLoc): int
{
    $score = 48; // Base relevance for verified published events
    if ($companyLoc !== '' && strcasecmp(trim($eventLoc), trim($companyLoc)) === 0) {
        $score += 20;
    }
    $interestLower = array_map(fn($s) => strtolower($s), $companyInterestNames);
    foreach ($eventCats as $cat) {
        $catL = strtolower($cat);
        foreach ($interestLower as $int) {
            if (str_contains($int, $catL) || str_contains($catL, $int)) {
                $score += 12;
                break;
            }
        }
    }
    if (!empty($eventAuds)) {
        $score += min(12, count($eventAuds) * 4);
    }
    return min(98, $score);
}

// Catat error teknis ke log server tanpa membocorkan path internal atau secret ke pengguna.
function app_log_error(string $category, string $action, string $detail, ?string $reqId = null): string
{
    $id = $reqId ?: ('req_' . bin2hex(random_bytes(4)));
    $clean = preg_replace('/[\r\n]+/', ' ', $detail);
    error_log(sprintf('[SponSort][%s][%s][%s] %s', $id, $category, $action, mb_substr((string)$clean, 0, 500)));
    return $id;
}

function is_post_max_size_exceeded(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && empty($_POST)
        && empty($_FILES)
        && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

function is_valid_calendar_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $value);
    return $dt !== false && $dt->format('Y-m-d') === $value;
}

// Terima bilangan bulat nonnegatif saja; tolak nilai negatif, desimal, atau melebihi batas.
function parse_strict_nonneg_int(mixed $raw, int $max): ?int
{
    $str = trim((string)$raw);
    if ($str === '' || !preg_match('/^\d+$/', $str)) {
        return null;
    }
    if (strlen($str) > 15) {
        return null;
    }
    $val = filter_var($str, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $max]]);
    return $val === false ? null : (int)$val;
}

function map_upload_error_message(int $code, string $label, string $maxLabel): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "$label melebihi batas ukuran ($maxLabel).",
        UPLOAD_ERR_PARTIAL => "$label hanya terunggah sebagian. Silakan pilih ulang dan coba lagi.",
        UPLOAD_ERR_NO_FILE => "$label wajib dipilih.",
        UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload server belum siap. Hubungi admin.',
        UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file ke penyimpanan sementara. Hubungi admin.',
        UPLOAD_ERR_EXTENSION => 'Unggahan diblokir oleh ekstensi PHP server.',
        default => "Gagal mengunggah $label.",
    };
}

function vercel_blob_enabled(): bool
{
    return IS_VERCEL && BLOB_READ_WRITE_TOKEN !== '' && function_exists('curl_init');
}

function vercel_blob_store_id(): ?string
{
    $parts = explode('_', BLOB_READ_WRITE_TOKEN);
    return (count($parts) >= 4 && $parts[3] !== '') ? $parts[3] : null;
}

function vercel_blob_store_host(): ?string
{
    $storeId = vercel_blob_store_id();
    return $storeId !== null ? strtolower($storeId) . '.private.blob.vercel-storage.com' : null;
}

function vercel_blob_folder_for_dir(string $dir): ?string
{
    $norm = str_replace('\\', '/', rtrim($dir, '/\\'));
    return match ($norm) {
        str_replace('\\', '/', rtrim(UPLOAD_PROPOSALS_DIR, '/\\')) => 'proposals',
        str_replace('\\', '/', rtrim(UPLOAD_LOGOS_DIR, '/\\')) => 'logos',
        str_replace('\\', '/', rtrim(UPLOAD_EVENT_COVERS_DIR, '/\\')) => 'event-covers',
        default => null,
    };
}

function vercel_blob_put(string $pathname, string $binaryData, string $contentType): bool
{
    if (!vercel_blob_enabled()) {
        return false;
    }
    $storeId = vercel_blob_store_id();
    if ($storeId === null) {
        return false;
    }
    $url = 'https://vercel.com/api/blob/?pathname=' . rawurlencode(ltrim($pathname, '/'));
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $binaryData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . BLOB_READ_WRITE_TOKEN,
            'x-api-version: 13',
            'x-vercel-blob-store-id: ' . $storeId,
            'x-vercel-blob-access: private',
            'x-content-type: ' . $contentType,
            'x-add-random-suffix: 0',
            'x-content-length: ' . strlen($binaryData),
            'Content-Type: ' . $contentType,
        ],
    ]);
    $res = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $res !== false && $status >= 200 && $status < 300;
}

function vercel_blob_get(string $pathname): ?array
{
    if (!vercel_blob_enabled()) {
        return null;
    }
    $host = vercel_blob_store_host();
    if ($host === null) {
        return null;
    }
    $url = 'https://' . $host . '/' . ltrim($pathname, '/');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . BLOB_READ_WRITE_TOKEN,
        ],
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ctype = (string)(curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '');
    curl_close($ch);
    if ($body === false || $status !== 200) {
        return null;
    }
    return ['body' => $body, 'content_type' => $ctype];
}

function vercel_blob_delete(string $pathname): void
{
    if (!vercel_blob_enabled()) {
        return;
    }
    $storeId = vercel_blob_store_id();
    $host = vercel_blob_store_host();
    if ($storeId === null || $host === null) {
        return;
    }
    $blobUrl = 'https://' . $host . '/' . ltrim($pathname, '/');
    $payload = json_encode(['urls' => [$blobUrl]]);
    if ($payload === false) {
        return;
    }
    $ch = curl_init('https://vercel.com/api/blob/delete');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . BLOB_READ_WRITE_TOKEN,
            'x-api-version: 13',
            'x-vercel-blob-store-id: ' . $storeId,
            'Content-Type: application/json',
        ],
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function delete_uploaded_file(string $dir, ?string $ref): void
{
    $ref = basename((string)$ref);
    if ($ref === '') {
        return;
    }
    $folder = vercel_blob_folder_for_dir($dir);
    if ($folder !== null && vercel_blob_enabled()) {
        vercel_blob_delete($folder . '/' . $ref);
    }
    $path = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $ref;
    if (is_file($path)) {
        @unlink($path);
    }
}

function store_uploaded_local_file(array $file, string $targetDir, string $safeName, string $action, string $userFailMsg): string
{
    $tmp = (string)($file['tmp_name'] ?? '');
    if (IS_VERCEL) {
        $folder = vercel_blob_folder_for_dir($targetDir);
        $bytes = ($tmp !== '' && is_file($tmp)) ? @file_get_contents($tmp) : false;
        $mime = ($tmp !== '' && is_file($tmp)) ? ((new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream') : 'application/octet-stream';
        if ($folder === null || $bytes === false || !vercel_blob_put($folder . '/' . $safeName, $bytes, $mime)) {
            app_log_error('upload', $action, 'Vercel Blob upload failed');
            throw new RuntimeException($userFailMsg);
        }
        return $safeName;
    }
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        app_log_error('upload', $action, 'Target upload directory could not be created');
        throw new RuntimeException($userFailMsg);
    }
    if (!is_writable($targetDir)) {
        app_log_error('upload', $action, 'Target upload directory is not writable');
        throw new RuntimeException($userFailMsg);
    }
    if ($tmp === '' || !is_file($tmp) || !is_uploaded_file($tmp)) {
        app_log_error('upload', $action, 'Uploaded temporary file is missing or invalid');
        throw new RuntimeException($userFailMsg);
    }
    $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;
    if (!@move_uploaded_file($tmp, $dest)) {
        app_log_error('upload', $action, 'move_uploaded_file failed');
        throw new RuntimeException($userFailMsg);
    }
    return $safeName;
}

// Validasi dan simpan proposal PDF (maks 5 MB, cek signature + struktur PDF) dengan nama acak.
function handle_pdf_upload(array $file): array
{
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException(map_upload_error_message($err, 'Dokumen proposal PDF', '5 MB'));
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        throw new RuntimeException('File PDF kosong (0 byte). Pilih dokumen PDF yang valid.');
    }
    if ($size > MAX_PDF_BYTES) {
        throw new RuntimeException('Ukuran file PDF maksimal 5 MB.');
    }
    $origName = basename((string)($file['name'] ?? 'proposal.pdf'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        throw new RuntimeException('Dokumen proposal wajib berformat .pdf.');
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    $body = $tmp !== '' && is_file($tmp) ? @file_get_contents($tmp) : false;
    if ($body === false || !str_starts_with($body, '%PDF-')) {
        throw new RuntimeException('File yang diunggah bukan dokumen PDF yang valid.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
        throw new RuntimeException('Format internal file bukan PDF yang valid.');
    }
    $hasEof = str_contains(substr($body, -1024), '%%EOF');
    $hasStructure = str_contains($body, 'obj') && (str_contains($body, '/Type') || str_contains($body, '/Root') || str_contains($body, 'xref'));
    if (!$hasEof || !$hasStructure) {
        throw new RuntimeException('File PDF tampak rusak atau tidak terbaca. Ekspor ulang PDF lalu unggah kembali.');
    }

    $safeName = 'prop-' . date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.pdf';
    store_uploaded_local_file(
        $file,
        UPLOAD_PROPOSALS_DIR,
        $safeName,
        'send_proposal',
        'PDF belum dapat disimpan. Coba kembali atau hubungi admin.'
    );

    return [
        'document_ref' => $safeName,
        'document_name' => mb_substr($origName, 0, 250),
    ];
}

// Validasi dan simpan upload gambar (logo atau cover event) dengan cek MIME dan ukuran.
function validate_and_store_image_upload(
    array $file,
    int $maxBytes,
    string $maxLabel,
    string $label,
    string $prefix,
    string $targetDir,
    string $action,
    string $failMsg
): string {
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException(map_upload_error_message($err, $label, $maxLabel));
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        throw new RuntimeException("$label kosong (0 byte). Pilih file gambar yang valid.");
    }
    if ($size > $maxBytes) {
        throw new RuntimeException("Ukuran $label maksimal $maxLabel.");
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $tmp !== '' && is_file($tmp) ? ($finfo->file($tmp) ?: '') : '';
    $allowed = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime]) || @getimagesize($tmp) === false) {
        throw new RuntimeException("$label harus berupa gambar PNG, JPG, atau WEBP yang valid.");
    }
    $safeName = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    return store_uploaded_local_file($file, $targetDir, $safeName, $action, $failMsg);
}

function handle_logo_upload(array $file): string
{
    return validate_and_store_image_upload(
        $file,
        MAX_LOGO_BYTES,
        '2 MB',
        'Logo',
        'logo',
        UPLOAD_LOGOS_DIR,
        'update_profile',
        'Logo belum dapat disimpan ke penyimpanan. Coba kembali atau hubungi admin.'
    );
}

function handle_event_cover_upload(array $file): string
{
    return validate_and_store_image_upload(
        $file,
        MAX_EVENT_COVER_BYTES,
        '5 MB',
        'Foto Event',
        'event',
        UPLOAD_EVENT_COVERS_DIR,
        'save_event_item',
        'Foto Event belum dapat disimpan. Coba kembali atau hubungi admin.'
    );
}

function delete_event_cover_file(?string $ref): void
{
    delete_uploaded_file(UPLOAD_EVENT_COVERS_DIR, $ref);
}

function delete_logo_file(?string $ref): void
{
    delete_uploaded_file(UPLOAD_LOGOS_DIR, $ref);
}

function delete_proposal_file(?string $ref): void
{
    delete_uploaded_file(UPLOAD_PROPOSALS_DIR, $ref);
}

// Buat file PDF contoh secara lokal tanpa library eksternal jika belum tersedia.
function generate_sample_pdf(string $destPath, string $eventTitle, string $eoName, string $location, string $fundingStr): void
{
    $escPdf = static fn(string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', '', $s));
    $streamLines = implode("\n", [
        'BT',
        '/F1 18 Tf',
        '56 760 Td',
        '(SPONSORT - PROPOSAL SPONSORSHIP RESMI) Tj',
        '/F1 11 Tf',
        '0 -28 Td',
        '(Event: ' . $escPdf($eventTitle) . ') Tj',
        '0 -18 Td',
        '(Penyelenggara (EO): ' . $escPdf($eoName) . ') Tj',
        '0 -18 Td',
        '(Lokasi Kota/Daerah: ' . $escPdf($location) . ') Tj',
        '0 -18 Td',
        '(Paket / Kebutuhan Dana: ' . $escPdf($fundingStr) . ') Tj',
        '0 -28 Td',
        '(Ringkasan Manfaat & Eksposur Sponsor:) Tj',
        '0 -18 Td',
        '(1. Penempatan logo resmi di panggung, media sosial, dan publikasi utama.) Tj',
        '0 -18 Td',
        '(2. Booth aktivasi produk & interaksi langsung dengan target audiens relevan.) Tj',
        '0 -18 Td',
        '(3. Pelaporan dampak dan dokumentasi pasca-acara terstruktur.) Tj',
        '0 -28 Td',
        '(Catatan: Dokumen ini diunggah melalui platform SponSort untuk peninjauan resmi.) Tj',
        'ET',
    ]);

    $objects = [
        1 => "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        2 => "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        3 => "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
        4 => "4 0 obj\n<< /Length " . strlen($streamLines) . " >>\nstream\n" . $streamLines . "\nendstream\nendobj\n",
        5 => "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0 => 0];
    foreach ($objects as $i => $obj) {
        $offsets[$i] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";
    file_put_contents($destPath, $pdf);
}

// Simpan pesan notifikasi sementara (flash) di session untuk ditampilkan setelah redirect.
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}


function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function redirect_with_flash(string $url, string $type, string $message, int $statusCode = 303): never
{
    set_flash($type, $message);
    if (IS_VERCEL && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . $url, true, $statusCode);
    exit;
}


function proposal_status_badge(string $status): array
{
    return match ($status) {
        'NEW' => ['class' => 'pill-new', 'label' => 'NEW · Terkirim'],
        'IN_REVIEW' => ['class' => 'pill-review', 'label' => 'IN REVIEW · Ditinjau'],
        'ACCEPTED' => ['class' => 'pill-accepted', 'label' => 'ACCEPTED · Disetujui'],
        'REJECTED' => ['class' => 'pill-rejected', 'label' => 'REJECTED · Ditolak'],
        default => ['class' => 'pill-muted', 'label' => $status],
    };
}


function verification_badge(string $status): array
{
    return match ($status) {
        'VERIFIED' => ['class' => 'pill-accepted', 'label' => 'VERIFIED'],
        'PENDING' => ['class' => 'pill-review', 'label' => 'PENDING REVIEW'],
        'REJECTED' => ['class' => 'pill-rejected', 'label' => 'REJECTED'],
        default => ['class' => 'pill-muted', 'label' => $status],
    };
}

require_once __DIR__ . '/ui.php';
