<?php
/**
 * Company / Brand Sponsor Workspace Controller
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_role('COMPANY');
$uid = (int)$user['user_id'];
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'discover', 'proposals', 'messages', 'saved', 'notifications', 'profile'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

// Handle Company-specific POST actions before HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($tab, ['profile', 'notifications'], true)) {
    require_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if (!is_verified_user($user)) {
            throw new RuntimeException('Akun Perusahaan Anda berstatus ' . $user['verification_status'] . '. Fitur ini terbuka setelah verifikasi Admin.');
        }

        if ($action === 'im_interested') {
            $eventId = (int)($_POST['event_id'] ?? 0);
            $msgText = trim((string)($_POST['initial_message'] ?? ''));
            if ($eventId <= 0 || $msgText === '') {
                throw new RuntimeException('Pesan ketertarikan tidak boleh kosong.');
            }
            $ev = db_fetch_one(
                'SELECT event_id, eo_id, name FROM event WHERE event_id = ? AND event_status = "PUBLISHED" LIMIT 1',
                'i',
                [$eventId]
            );
            if (!$ev) {
                throw new RuntimeException('Event tidak ditemukan atau tidak aktif.');
            }

            // Check existing OPEN INTEREST conversation (BR-13 / ux_conv_open_interest)
            $existing = db_fetch_one(
                'SELECT conversation_id FROM conversation WHERE event_id = ? AND company_id = ? AND source = "INTEREST" AND state = "OPEN" LIMIT 1',
                'ii',
                [$eventId, $uid]
            );

            $convId = db_transaction(function () use ($existing, $eventId, $uid, $msgText, $ev, $user) {
                if ($existing) {
                    $cid = (int)$existing['conversation_id'];
                    $enc = encrypt_chat_body($msgText, $cid);
                    db_exec('INSERT INTO message (conversation_id, sender_id, body, sent_at) VALUES (?, ?, ?, NOW())', 'iis', [$cid, $uid, $enc]);
                    return $cid;
                }
                $cid = db_insert(
                    'INSERT INTO conversation (event_id, company_id, source, proposal_id, state, created_at) VALUES (?, ?, "INTEREST", NULL, "OPEN", NOW())',
                    'ii',
                    [$eventId, $uid]
                );
                $enc = encrypt_chat_body($msgText, $cid);
                db_exec('INSERT INTO message (conversation_id, sender_id, body, sent_at) VALUES (?, ?, ?, NOW())', 'iis', [$cid, $uid, $enc]);

                $notifText = $user['name'] . ' menekan "I\'m Interested" pada event ' . $ev['name'] . '.';
                db_exec(
                    'INSERT INTO notification (recipient_id, type, conversation_id, message_text, is_read, created_at)
                     VALUES (?, "INTEREST_RECEIVED", ?, ?, 0, NOW())',
                    'iis',
                    [(int)$ev['eo_id'], $cid, mb_substr($notifText, 0, 500)]
                );
                return $cid;
            });

            redirect_with_flash('company.php?tab=messages&conv=' . $convId, 'success', 'Discussion Room dibuka dan pesan terenkripsi telah dikirim ke EO.');
        }

        if ($action === 'respond_proposal') {
            $proposalId = (int)($_POST['proposal_id'] ?? 0);
            $decision = ($_POST['decision'] ?? '') === 'ACCEPTED' ? 'ACCEPTED' : 'REJECTED';
            $reasonId = (int)($_POST['response_reason_id'] ?? 0);
            $note = mb_substr(trim((string)($_POST['response_note'] ?? '')), 0, 2000);

            $prop = db_fetch_one(
                'SELECT p.*, e.eo_id, e.name AS event_name
                 FROM proposal p
                 JOIN event e ON e.event_id = p.event_id
                 WHERE p.proposal_id = ? AND p.company_id = ? LIMIT 1',
                'ii',
                [$proposalId, $uid]
            );
            if (!$prop) {
                throw new RuntimeException('Proposal tidak ditemukan.');
            }
            if ($prop['status'] !== 'IN_REVIEW') {
                throw new RuntimeException('Proposal harus berstatus IN_REVIEW untuk dapat diberikan keputusan.');
            }

            $expectedType = $decision === 'ACCEPTED' ? 'ACCEPT' : 'REJECT';
            $reasonRow = null;
            if ($reasonId > 0) {
                $reasonRow = db_fetch_one(
                    'SELECT * FROM response_reason WHERE reason_id = ? AND reason_type = ? AND is_active = 1 LIMIT 1',
                    'is',
                    [$reasonId, $expectedType]
                );
                if (!$reasonRow) {
                    throw new RuntimeException('Pilihan alasan keputusan tidak valid.');
                }
            }

            if ($decision === 'REJECTED') {
                if (!$reasonRow) {
                    throw new RuntimeException('Penolakan proposal wajib memilih alasan penolakan (FR-18).');
                }
                if ((int)$reasonRow['requires_note'] === 1 && $note === '') {
                    throw new RuntimeException('Alasan "Other" mewajibkan catatan tambahan penjelasan.');
                }
            }

            db_transaction(function () use ($proposalId, $decision, $reasonId, $note, $prop, $user) {
                db_exec(
                    'UPDATE proposal SET status = ?, responded_at = NOW(), response_reason_id = ?, response_note = ?
                     WHERE proposal_id = ? AND status = "IN_REVIEW"',
                    'sisi',
                    [$decision, $reasonId > 0 ? $reasonId : null, $note ?: null, $proposalId]
                );

                if ($decision === 'REJECTED') {
                    db_exec(
                        'UPDATE conversation SET state = "CLOSED", closed_at = NOW() WHERE proposal_id = ?',
                        'i',
                        [$proposalId]
                    );
                } else {
                    // Ensure conversation exists & stays OPEN, and request Partner Kami permission
                    $conv = db_fetch_one('SELECT conversation_id FROM conversation WHERE proposal_id = ?', 'i', [$proposalId]);
                    if (!$conv) {
                        db_insert(
                            'INSERT INTO conversation (event_id, company_id, source, proposal_id, state, created_at)
                             VALUES (?, ?, "PROPOSAL", ?, "OPEN", NOW())',
                            'iii',
                            [(int)$prop['event_id'], (int)$prop['company_id'], $proposalId]
                        );
                    }
                    db_exec(
                        'INSERT IGNORE INTO partner_display_approval (proposal_id, status, requested_at) VALUES (?, "PENDING", NOW())',
                        'i',
                        [$proposalId]
                    );
                    db_exec(
                        'INSERT INTO notification (recipient_id, type, proposal_id, message_text, is_read, created_at)
                         VALUES (?, "PARTNER_APPROVAL_REQUEST", ?, ?, 0, NOW())',
                        'iis',
                        [
                            (int)$prop['eo_id'],
                            $proposalId,
                            mb_substr($user['name'] . ' meminta izin menampilkan logo Anda di section Partner Kami untuk event ' . $prop['event_name'] . '.', 0, 500),
                        ]
                    );
                }

                $respText = $user['name'] . ' memberikan keputusan ' . $decision . ' untuk proposal ' . $prop['event_name'] . '.';
                db_exec(
                    'INSERT INTO notification (recipient_id, type, proposal_id, message_text, is_read, created_at)
                     VALUES (?, "PROPOSAL_RESPONDED", ?, ?, 0, NOW())',
                    'iis',
                    [(int)$prop['eo_id'], $proposalId, mb_substr($respText, 0, 500)]
                );
            });

            $msg = $decision === 'ACCEPTED'
                ? 'Proposal ACCEPTED! Discussion Room tetap terbuka dan permintaan izin Partner Kami dikirim ke EO.'
                : 'Proposal REJECTED dengan alasan tercatat. Ruang diskusi proposal telah ditutup.';
            redirect_with_flash('company.php?tab=proposals&id=' . $proposalId, 'success', $msg);
        }
    } catch (Throwable $e) {
        redirect_with_flash('company.php?tab=' . $tab, 'danger', $e->getMessage());
    }
}

$tabTitles = ['dashboard' => 'Dashboard Company', 'discover' => 'Cari Event', 'proposals' => 'Proposal Masuk', 'messages' => 'Diskusi', 'saved' => 'Event Tersimpan', 'notifications' => 'Notifikasi', 'profile' => 'Edit Profil'];
$pageTitle = ($tabTitles[$tab] ?? 'Workspace Company') . ' · SponSort';
$bodyClass = 'role-company';
$isWorkspace = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';

$viewFile = __DIR__ . '/views/company/' . $tab . '.php';
if (in_array($tab, ['messages', 'notifications', 'profile'], true)) {
    $viewFile = __DIR__ . '/views/shared/' . $tab . '.php';
}
require $viewFile;

require __DIR__ . '/includes/footer.php';
