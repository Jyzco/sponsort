<?php
// Controller workspace Company: kelola discovery event, ketertarikan, dan respons proposal.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/workspace_actions.php';

$user = require_role('COMPANY');
$uid = (int)$user['user_id'];
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'discover', 'proposals', 'messages', 'saved', 'notifications', 'profile'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

$formState = [];

if (is_post_max_size_exceeded()) {
    http_response_code(413);
    $formState['oversize_error'] = $tab === 'profile'
        ? 'Ukuran unggahan melebihi batas server. Pastikan logo maksimal 2 MB.'
        : 'Ukuran unggahan melebihi batas kapasitas request server.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($tab, ['profile', 'notifications'], true)) {
    handle_shared_workspace_post($user, $tab, $formState);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if (!is_verified_user($user)) {
        redirect_with_flash('company.php?tab=' . $tab, 'danger', 'Akun Perusahaan Anda berstatus ' . $user['verification_status'] . '. Fitur ini terbuka setelah verifikasi Admin.', 303);
    }

    // Buka Discussion Room terenkripsi dari tombol "I'm Interested" di Discover.
    if ($action === 'im_interested') {
        $eventId = parse_strict_nonneg_int($_POST['event_id'] ?? '0', 999999999) ?? 0;
        $msgText = trim((string)($_POST['initial_message'] ?? ''));

        $ev = $eventId > 0
            ? db_fetch_one(
                'SELECT e.event_id, e.eo_id, e.name
                 FROM event e
                 JOIN user_account u ON u.user_id = e.eo_id
                 WHERE e.event_id = ? AND e.event_status = "PUBLISHED" AND u.is_active = 1 AND u.verification_status = "VERIFIED"
                 LIMIT 1',
                'i',
                [$eventId]
            )
            : null;
        if (!$ev) {
            redirect_with_flash('company.php?tab=discover', 'danger', 'Event tidak ditemukan atau tidak aktif.', 303);
        }

        $errors = [];
        if ($msgText === '') {
            $errors['initial_message'] = 'Pesan pembuka tidak boleh kosong.';
        } elseif (mb_strlen($msgText) > 4000) {
            $errors['initial_message'] = 'Pesan pembuka maksimal 4000 karakter.';
        }

        if (!empty($errors)) {
            $formState['interest_old'] = ['event_id' => $eventId, 'initial_message' => $msgText];
            $formState['interest_errors'] = $errors;
            $tab = 'discover';
            $_GET['event_id'] = $eventId;
        } else {
            try {
                $convId = db_transaction(function () use ($eventId, $uid, $msgText, $ev, $user) {
                    $existing = db_fetch_one(
                        'SELECT conversation_id FROM conversation WHERE event_id = ? AND company_id = ? AND source = "INTEREST" AND state = "OPEN" LIMIT 1 FOR UPDATE',
                        'ii',
                        [$eventId, $uid]
                    );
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

                $_SESSION['clear_drafts'][] = 'interestForm';
                redirect_with_flash('company.php?tab=messages&conv=' . $convId, 'success', 'Discussion Room dibuka dan pesan terenkripsi telah dikirim ke EO.', 303);
            } catch (Throwable $e) {
                app_log_error('db', 'im_interested', $e->getMessage());
                $formState['interest_old'] = ['event_id' => $eventId, 'initial_message' => $msgText];
                $formState['interest_errors'] = ['initial_message' => 'Gagal mengirim pesan ketertarikan. Silakan coba lagi.'];
                $tab = 'discover';
                $_GET['event_id'] = $eventId;
            }
        }
    // Proses keputusan final Company (ACCEPTED/REJECTED) dan sinkronkan status ruang diskusi.
    } elseif ($action === 'respond_proposal') {
        $proposalId = parse_strict_nonneg_int($_POST['proposal_id'] ?? '0', 999999999) ?? 0;
        $decision = (string)($_POST['decision'] ?? '');
        $reasonId = parse_strict_nonneg_int($_POST['response_reason_id'] ?? '0', 999999999) ?? 0;
        $note = trim((string)($_POST['response_note'] ?? ''));

        $prop = $proposalId > 0
            ? db_fetch_one(
                'SELECT p.*, e.eo_id, e.name AS event_name
                 FROM proposal p
                 JOIN event e ON e.event_id = p.event_id
                 WHERE p.proposal_id = ? AND p.company_id = ? LIMIT 1',
                'ii',
                [$proposalId, $uid]
            )
            : null;
        if (!$prop) {
            redirect_with_flash('company.php?tab=proposals', 'danger', 'Proposal tidak ditemukan.', 303);
        }
        if ($prop['status'] !== 'IN_REVIEW') {
            redirect_with_flash(
                'company.php?tab=proposals&id=' . $proposalId,
                'warn',
                'Proposal sudah berstatus ' . $prop['status'] . ' sehingga keputusan tidak dapat diulang.',
                303
            );
        }

        $errors = [];
        if (!in_array($decision, ['ACCEPTED', 'REJECTED'], true)) {
            $errors['form'] = 'Keputusan proposal tidak valid.';
        } else {
            $expectedType = $decision === 'ACCEPTED' ? 'ACCEPT' : 'REJECT';
            $reasonRow = null;
            if ($reasonId > 0) {
                $reasonRow = db_fetch_one(
                    'SELECT * FROM response_reason WHERE reason_id = ? AND reason_type = ? AND is_active = 1 LIMIT 1',
                    'is',
                    [$reasonId, $expectedType]
                );
                if (!$reasonRow) {
                    $errors['response_reason_id'] = 'Pilihan alasan keputusan tidak valid.';
                }
            }

            if ($decision === 'REJECTED') {
                if (!$reasonRow) {
                    $errors['response_reason_id'] = 'Penolakan proposal wajib memilih alasan penolakan.';
                } elseif ((int)$reasonRow['requires_note'] === 1 && $note === '') {
                    $errors['response_note'] = 'Alasan "Other" mewajibkan catatan tambahan penjelasan.';
                }
            }
        }

        if (mb_strlen($note) > 2000) {
            $errors['response_note'] = 'Catatan maksimal 2000 karakter.';
        }

        if (!empty($errors)) {
            $formState['respond_old'] = [
                'decision' => $decision,
                'response_reason_id' => $reasonId,
                'response_note' => $note,
            ];
            $formState['respond_errors'] = $errors;
            $tab = 'proposals';
            $_GET['id'] = $proposalId;
        } else {
            try {
                db_transaction(function () use ($proposalId, $uid, $decision, $reasonId, $note, $prop, $user) {
                    $affected = db_exec(
                        'UPDATE proposal SET status = ?, responded_at = NOW(), response_reason_id = ?, response_note = ?
                         WHERE proposal_id = ? AND company_id = ? AND status = "IN_REVIEW"',
                        'sisii',
                        [$decision, $reasonId > 0 ? $reasonId : null, $note !== '' ? $note : null, $proposalId, $uid]
                    );
                    if ($affected !== 1) {
                        throw new RuntimeException('CONCURRENT_DECISION');
                    }

                    if ($decision === 'REJECTED') {
                        db_exec(
                            'UPDATE conversation SET state = "CLOSED", closed_at = NOW() WHERE proposal_id = ?',
                            'i',
                            [$proposalId]
                        );
                    } else {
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
                redirect_with_flash('company.php?tab=proposals&id=' . $proposalId, 'success', $msg, 303);
            } catch (RuntimeException $re) {
                if ($re->getMessage() === 'CONCURRENT_DECISION') {
                    redirect_with_flash(
                        'company.php?tab=proposals&id=' . $proposalId,
                        'warn',
                        'Keputusan proposal telah diproses lebih dulu oleh permintaan lain. Status terbaru ditampilkan.',
                        303
                    );
                }
                app_log_error('db', 'respond_proposal', $re->getMessage());
                redirect_with_flash('company.php?tab=proposals&id=' . $proposalId, 'danger', 'Gagal menyimpan keputusan proposal.', 303);
            } catch (Throwable $e) {
                app_log_error('db', 'respond_proposal', $e->getMessage());
                redirect_with_flash('company.php?tab=proposals&id=' . $proposalId, 'danger', 'Gagal menyimpan keputusan proposal. Silakan coba lagi.', 303);
            }
        }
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
