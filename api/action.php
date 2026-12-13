<?php
// Endpoint AJAX privat untuk aksi simpan, chat terenkripsi, dan notifikasi.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Silakan login terlebih dahulu.']);
    exit;
}

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$uid = (int)$user['user_id'];
$role = $user['role'];

// Aksi baca hanya boleh GET; aksi ubah data wajib POST + token CSRF.
$readOnlyActions = ['fetch_messages'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !in_array($action, $readOnlyActions, true)) {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['ok' => false, 'error' => 'Aksi ini hanya menerima metode POST.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token CSRF tidak valid.']);
    exit;
}

try {
    switch ($action) {
        case 'toggle_save_event':
            if ($role !== 'COMPANY' || !is_verified_user($user)) {
                throw new RuntimeException('Hanya Company terverifikasi yang dapat menyimpan Event.');
            }
            $eventId = (int)($_POST['event_id'] ?? 0);
            if ($eventId <= 0) throw new RuntimeException('Event tidak valid.');
            $exists = db_fetch_one('SELECT 1 AS ok FROM saved_event WHERE company_id = ? AND event_id = ?', 'ii', [$uid, $eventId]);
            if ($exists) {
                db_exec('DELETE FROM saved_event WHERE company_id = ? AND event_id = ?', 'ii', [$uid, $eventId]);
                echo json_encode(['ok' => true, 'saved' => false, 'message' => 'Event dihapus dari daftar tersimpan (privat).']);
            } else {
                // Simpan bersifat privat: tidak membuat notifikasi ke EO (BR-05).
                db_exec('INSERT IGNORE INTO saved_event (company_id, event_id, saved_at) VALUES (?, ?, NOW())', 'ii', [$uid, $eventId]);
                echo json_encode(['ok' => true, 'saved' => true, 'message' => 'Event disimpan secara privat (tanpa notifikasi ke EO).']);
            }
            break;

        case 'toggle_save_company':
            if ($role !== 'EO' || !is_verified_user($user)) {
                throw new RuntimeException('Hanya EO terverifikasi yang dapat menyimpan Company.');
            }
            $companyId = (int)($_POST['company_id'] ?? 0);
            if ($companyId <= 0) throw new RuntimeException('Company tidak valid.');
            $exists = db_fetch_one('SELECT 1 AS ok FROM saved_company WHERE eo_id = ? AND company_id = ?', 'ii', [$uid, $companyId]);
            if ($exists) {
                db_exec('DELETE FROM saved_company WHERE eo_id = ? AND company_id = ?', 'ii', [$uid, $companyId]);
                echo json_encode(['ok' => true, 'saved' => false, 'message' => 'Company dihapus dari daftar tersimpan (privat).']);
            } else {
                // Simpan bersifat privat: tidak membuat notifikasi ke Company (BR-06).
                db_exec('INSERT IGNORE INTO saved_company (eo_id, company_id, saved_at) VALUES (?, ?, NOW())', 'ii', [$uid, $companyId]);
                echo json_encode(['ok' => true, 'saved' => true, 'message' => 'Company disimpan secara privat (tanpa notifikasi ke Company).']);
            }
            break;

        case 'send_message':
            if (!in_array($role, ['EO', 'COMPANY'], true) || !is_verified_user($user)) {
                throw new RuntimeException('Hanya EO atau Company terverifikasi yang dapat mengirim pesan.');
            }
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $body = trim((string)($_POST['body'] ?? ''));
            if ($convId <= 0 || $body === '') {
                throw new RuntimeException('Pesan tidak boleh kosong.');
            }
            if (mb_strlen($body) > 4000) {
                throw new RuntimeException('Pesan maksimal 4000 karakter.');
            }

            $conv = db_fetch_one(
                'SELECT c.*, e.eo_id FROM conversation c JOIN event e ON e.event_id = c.event_id WHERE c.conversation_id = ? LIMIT 1',
                'i',
                [$convId]
            );
            if (!$conv) throw new RuntimeException('Ruang diskusi tidak ditemukan.');
            $isParticipant = ($role === 'COMPANY' && (int)$conv['company_id'] === $uid)
                || ($role === 'EO' && (int)$conv['eo_id'] === $uid);
            if (!$isParticipant) throw new RuntimeException('Anda tidak berwenang mengakses ruang diskusi ini.');
            if ($conv['state'] !== 'OPEN') throw new RuntimeException('Ruang diskusi ini telah ditutup (CLOSED).');

            $encrypted = encrypt_chat_body($body, $convId);
            $msgId = db_insert(
                'INSERT INTO message (conversation_id, sender_id, body, sent_at) VALUES (?, ?, ?, NOW())',
                'iis',
                [$convId, $uid, $encrypted]
            );
            $row = db_fetch_one('SELECT message_id, sender_id, sent_at FROM message WHERE message_id = ?', 'i', [$msgId]);
            echo json_encode([
                'ok' => true,
                'message' => [
                    'message_id' => (int)$row['message_id'],
                    'sender_id' => (int)$row['sender_id'],
                    'sender_name' => $user['name'],
                    'is_me' => true,
                    'body' => $body,
                    'sent_at' => format_date_id($row['sent_at'], true),
                ],
            ]);
            break;

        case 'fetch_messages':
            if (!in_array($role, ['EO', 'COMPANY'], true)) {
                throw new RuntimeException('Akses pesan ditolak untuk Admin karena isi percakapan dienkripsi di server khusus untuk peserta diskusi.');
            }
            $convId = (int)($_GET['conversation_id'] ?? 0);
            $afterId = (int)($_GET['after_id'] ?? 0);
            $conv = db_fetch_one(
                'SELECT c.*, e.eo_id, eo.name AS eo_name, cmp.name AS company_name
                 FROM conversation c
                 JOIN event e ON e.event_id = c.event_id
                 JOIN event_organizer eo ON eo.user_id = e.eo_id
                 JOIN company cmp ON cmp.user_id = c.company_id
                 WHERE c.conversation_id = ? LIMIT 1',
                'i',
                [$convId]
            );
            if (!$conv) throw new RuntimeException('Percakapan tidak ditemukan.');
            $isParticipant = ($role === 'COMPANY' && (int)$conv['company_id'] === $uid)
                || ($role === 'EO' && (int)$conv['eo_id'] === $uid);
            if (!$isParticipant) throw new RuntimeException('Akses ditolak.');

            $rows = db_fetch_all(
                'SELECT message_id, sender_id, body, sent_at
                 FROM message
                 WHERE conversation_id = ? AND message_id > ?
                 ORDER BY sent_at ASC, message_id ASC',
                'ii',
                [$convId, $afterId]
            );
            $out = [];
            foreach ($rows as $r) {
                $sid = (int)$r['sender_id'];
                $out[] = [
                    'message_id' => (int)$r['message_id'],
                    'sender_id' => $sid,
                    'sender_name' => $sid === (int)$conv['company_id'] ? $conv['company_name'] : $conv['eo_name'],
                    'is_me' => $sid === $uid,
                    'body' => decrypt_chat_body($r['body'], $convId),
                    'sent_at' => format_date_id($r['sent_at'], true),
                ];
            }
            echo json_encode(['ok' => true, 'state' => $conv['state'], 'messages' => $out]);
            break;

        case 'mark_notifications_read':
            db_exec('UPDATE notification SET is_read = 1 WHERE recipient_id = ? AND is_read = 0', 'i', [$uid]);
            echo json_encode(['ok' => true]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Aksi tidak dikenal.']);
    }
} catch (RuntimeException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    app_log_error('api', (string)$action, $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Terjadi gangguan pada server. Silakan coba lagi.']);
}
