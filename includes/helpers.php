<?php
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

/**
 * Mengenkripsi isi pesan Discussion Room di sisi server menggunakan AES-256-GCM.
 * Menghentikan penyimpanan (throw RuntimeException) jika kunci belum dikonfigurasi
 * atau proses enkripsi gagal, tanpa fallback ke plaintext.
 */
function encrypt_chat_body(string $plaintext, int $conversationId): string
{
    if (CHAT_ENC_KEY === '' || !extension_loaded('openssl') || !function_exists('openssl_encrypt')) {
        throw new RuntimeException('Konfigurasi enkripsi pesan belum aktif. Penyimpanan pesan dibatalkan.');
    }
    $key = hash('sha256', CHAT_ENC_KEY . '|conv:' . $conversationId, true);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'conv:' . $conversationId);
    if ($cipher === false || $tag === '') {
        throw new RuntimeException('Gagal mengenkripsi pesan. Penyimpanan pesan dibatalkan demi keamanan.');
    }
    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

/**
 * Mendekripsi isi pesan Discussion Room yang tersimpan dengan format AES-256-GCM (enc:v1:).
 */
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

/** Mengembalikan true jika runtime Vercel terhubung ke Vercel Blob. */
function vercel_blob_enabled(): bool
{
    return IS_VERCEL && BLOB_READ_WRITE_TOKEN !== '' && function_exists('curl_init');
}

/** Mengambil Store ID dari token BLOB_READ_WRITE_TOKEN (format vercel_blob_rw_<storeId>_<secret>). */
function vercel_blob_store_id(): ?string
{
    $parts = explode('_', BLOB_READ_WRITE_TOKEN);
    return (count($parts) >= 4 && $parts[3] !== '') ? $parts[3] : null;
}

/** Mengambil hostname store private Vercel Blob dari token BLOB_READ_WRITE_TOKEN. */
function vercel_blob_store_host(): ?string
{
    $storeId = vercel_blob_store_id();
    return $storeId !== null ? strtolower($storeId) . '.private.blob.vercel-storage.com' : null;
}

/** Mengunggah konten biner ke Vercel Blob (store private) melalui REST API native cURL (@vercel/blob v13). */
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

/** Mengunduh konten biner privat dari Vercel Blob dengan otorisasi Bearer token. */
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

/** Menghapus objek lama dari Vercel Blob bila tersedia. */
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

/**
 * Memvalidasi dan menyimpan berkas proposal PDF (maks 5 MB, ekstensi .pdf, magic bytes %PDF-).
 * Berkas disimpan dengan nama acak agar tidak dapat ditebak secara langsung.
 */
function handle_pdf_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas proposal PDF.');
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_PDF_BYTES) {
        throw new RuntimeException('Ukuran file PDF maksimal 5 MB.');
    }
    $origName = basename((string)($file['name'] ?? 'proposal.pdf'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        throw new RuntimeException('Dokumen proposal wajib berformat .pdf.');
    }

    $fh = fopen($file['tmp_name'], 'rb');
    $header = $fh ? fread($fh, 5) : '';
    if ($fh) fclose($fh);
    if ($header !== '%PDF-') {
        throw new RuntimeException('File yang diunggah bukan dokumen PDF yang valid.');
    }

    $safeName = 'prop-' . date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.pdf';
    if (IS_VERCEL) {
        $bytes = @file_get_contents($file['tmp_name']);
        if ($bytes === false || !vercel_blob_put('proposals/' . $safeName, $bytes, 'application/pdf')) {
            throw new RuntimeException('Penyimpanan cloud proposal belum siap. Hubungi administrator Vercel Blob.');
        }
    } else {
        if (!is_dir(UPLOAD_PROPOSALS_DIR)) {
            mkdir(UPLOAD_PROPOSALS_DIR, 0775, true);
        }
        $dest = UPLOAD_PROPOSALS_DIR . '/' . $safeName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException('Tidak dapat menyimpan berkas PDF ke penyimpanan.');
        }
    }

    return [
        'document_ref' => $safeName,
        'document_name' => mb_substr($origName, 0, 250),
    ];
}

function handle_logo_upload(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah logo.');
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_LOGO_BYTES) {
        throw new RuntimeException('Ukuran logo maksimal 2 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Logo harus berupa gambar PNG, JPG, atau WEBP.');
    }
    $safeName = 'logo-' . date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    if (IS_VERCEL) {
        $bytes = @file_get_contents($file['tmp_name']);
        if ($bytes === false || !vercel_blob_put('logos/' . $safeName, $bytes, $mime)) {
            throw new RuntimeException('Gagal mengunggah logo ke penyimpanan cloud.');
        }
        return $safeName;
    }
    if (!is_dir(UPLOAD_LOGOS_DIR)) {
        mkdir(UPLOAD_LOGOS_DIR, 0775, true);
    }
    $dest = UPLOAD_LOGOS_DIR . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Gagal menyimpan file logo.');
    }
    return $safeName;
}

/**
 * Foto Event opsional dari form Buat/Edit Event.
 * Mengembalikan nama file yang disimpan di UPLOAD_EVENT_COVERS_DIR atau Vercel Blob.
 */
function handle_event_cover_upload(array $file): string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Ukuran foto Event maksimal 5 MB.');
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah foto Event. Coba pilih ulang fotonya.');
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_EVENT_COVER_BYTES) {
        throw new RuntimeException('Ukuran foto Event maksimal 5 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Foto Event harus berupa gambar JPG, PNG, atau WEBP.');
    }
    $safeName = 'event-' . date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    if (IS_VERCEL) {
        $bytes = @file_get_contents($file['tmp_name']);
        if ($bytes === false || !vercel_blob_put('event-covers/' . $safeName, $bytes, $mime)) {
            throw new RuntimeException('Gagal menyimpan foto Event ke penyimpanan cloud.');
        }
        return $safeName;
    }
    if (!is_dir(UPLOAD_EVENT_COVERS_DIR)) {
        mkdir(UPLOAD_EVENT_COVERS_DIR, 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_EVENT_COVERS_DIR . '/' . $safeName)) {
        throw new RuntimeException('Gagal menyimpan foto Event.');
    }
    return $safeName;
}

/** Hapus file foto Event lama (dipanggil setelah foto diganti, dihapus, atau Event dihapus). */
function delete_event_cover_file(?string $ref): void
{
    $ref = basename((string)$ref);
    if ($ref === '') {
        return;
    }
    if (vercel_blob_enabled()) {
        vercel_blob_delete('event-covers/' . $ref);
    }
    $path = UPLOAD_EVENT_COVERS_DIR . '/' . $ref;
    if (is_file($path)) {
        @unlink($path);
    }
}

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

function redirect_with_flash(string $url, string $type, string $message): never
{
    set_flash($type, $message);
    if (IS_VERCEL && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . $url);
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
