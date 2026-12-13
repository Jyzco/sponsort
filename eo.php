<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_role('EO');
$uid = (int)$user['user_id'];
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'discover', 'events', 'proposals', 'partner_approvals', 'messages', 'saved', 'notifications', 'profile'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    redirect_with_flash('eo.php?tab=' . $tab, 'danger', 'File yang diunggah terlalu besar. Ukuran foto Event maksimal 5 MB.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($tab, ['profile', 'notifications'], true)) {
    require_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if (!is_verified_user($user)) {
            throw new RuntimeException('Akun EO Anda berstatus ' . $user['verification_status'] . '. Fitur ini terbuka setelah verifikasi Admin.');
        }

        if ($action === 'save_event_item') {
            $eventId = (int)($_POST['event_id'] ?? 0);
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 150);
            $startDate = (string)($_POST['start_date'] ?? '');
            $endDate = (string)($_POST['end_date'] ?? '');
            $location = mb_substr(trim((string)($_POST['location'] ?? '')), 0, 100);
            $description = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 2000);
            $mode = ($_POST['sponsorship_mode'] ?? 'AGGREGATE') === 'SINGLE' ? 'SINGLE' : 'AGGREGATE';
            $funding = max(0, (int)($_POST['funding_target'] ?? 0));
            $attendees = max(0, (int)($_POST['estimated_attendees'] ?? 0));
            $spType = mb_substr(trim((string)($_POST['sponsorship_type'] ?? '')), 0, 255);
            $benefits = mb_substr(trim((string)($_POST['benefits'] ?? '')), 0, 2000);
            $requirements = mb_substr(trim((string)($_POST['requirements'] ?? '')), 0, 2000);
            $criteria = mb_substr(trim((string)($_POST['event_criteria'] ?? '')), 0, 2000);
            $sdgGoal = (string)($_POST['sdg_goal'] ?? SDG_GOALS[0]);
            if (!in_array($sdgGoal, SDG_GOALS, true)) $sdgGoal = SDG_GOALS[0];
            $evStatus = (string)($_POST['event_status'] ?? 'PUBLISHED');
            if (!in_array($evStatus, ['DRAFT', 'PUBLISHED', 'CLOSED'], true)) $evStatus = 'PUBLISHED';
            $picName = mb_substr(trim((string)($_POST['pic_name'] ?? '')), 0, 150);
            $picContact = mb_substr(trim((string)($_POST['pic_contact'] ?? '')), 0, 150);
            $showContact = !empty($_POST['show_contact']) ? 1 : 0;
            $catIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['categories'] ?? [])))));
            $audIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['audiences'] ?? [])))));

            if ($name === '' || $startDate === '' || $endDate === '' || $location === '' || $description === '') {
                throw new RuntimeException('Nama event, tanggal, lokasi kota, dan deskripsi wajib diisi.');
            }
            if ($endDate < $startDate) {
                throw new RuntimeException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
            }
            if (empty($catIds) || empty($audIds)) {
                throw new RuntimeException('Pilih minimal 1 kategori event dan 1 target audiens.');
            }

            // Foto Event opsional: unggah baru, pertahankan yang lama, atau hapus.
            $oldCover = null;
            if ($eventId > 0) {
                $ownRow = db_fetch_one('SELECT cover_ref FROM event WHERE event_id = ? AND eo_id = ?', 'ii', [$eventId, $uid]);
                if (!$ownRow) throw new RuntimeException('Event tidak ditemukan atau bukan milik Anda.');
                $oldCover = $ownRow['cover_ref'] ?: null;
            }
            $coverRef = $oldCover;
            $newCover = null;
            if (!empty($_FILES['event_cover']['name'])) {
                $newCover = handle_event_cover_upload($_FILES['event_cover']);
                $coverRef = $newCover;
            } elseif (!empty($_POST['remove_cover'])) {
                $coverRef = null;
            }

            try {
                db_transaction(function () use (
                    $eventId,
                    $coverRef,
                    $uid,
                    $name,
                    $startDate,
                    $endDate,
                    $location,
                    $description,
                    $mode,
                    $funding,
                    $attendees,
                    $spType,
                    $benefits,
                    $requirements,
                    $criteria,
                    $sdgGoal,
                    $evStatus,
                    $picName,
                    $picContact,
                    $showContact,
                    $catIds,
                    $audIds
                ) {
                    if ($eventId > 0) {
                        $own = db_fetch_one('SELECT event_id FROM event WHERE event_id = ? AND eo_id = ?', 'ii', [$eventId, $uid]);
                        if (!$own) throw new RuntimeException('Event tidak ditemukan atau bukan milik Anda.');
                        db_exec(
                            'UPDATE event SET name=?, start_date=?, end_date=?, location=?, description=?, cover_ref=?, sponsorship_mode=?, funding_target=?, estimated_attendees=?, sponsorship_type=?, benefits=?, requirements=?, event_criteria=?, sdg_goal=?, event_status=?, pic_name=?, pic_contact=?, show_contact=? WHERE event_id=? AND eo_id=?',
                            'sssssssiisssssssssii',
                            [
                                $name,
                                $startDate,
                                $endDate,
                                $location,
                                $description,
                                $coverRef,
                                $mode,
                                $funding,
                                $attendees,
                                $spType ?: null,
                                $benefits ?: null,
                                $requirements ?: null,
                                $criteria ?: null,
                                $sdgGoal,
                                $evStatus,
                                $picName ?: null,
                                $picContact ?: null,
                                $showContact,
                                $eventId,
                                $uid
                            ]
                        );
                        db_exec('DELETE FROM event_event_category WHERE event_id = ?', 'i', [$eventId]);
                        db_exec('DELETE FROM event_target_audience WHERE event_id = ?', 'i', [$eventId]);
                    } else {
                        $eventId = db_insert(
                            'INSERT INTO event (eo_id, name, start_date, end_date, location, description, cover_ref, sponsorship_mode, funding_target, estimated_attendees, sponsorship_type, benefits, requirements, event_criteria, sdg_goal, event_status, pic_name, pic_contact, show_contact, created_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                            'isssssssiissssssssi',
                            [
                                $uid,
                                $name,
                                $startDate,
                                $endDate,
                                $location,
                                $description,
                                $coverRef,
                                $mode,
                                $funding,
                                $attendees,
                                $spType ?: null,
                                $benefits ?: null,
                                $requirements ?: null,
                                $criteria ?: null,
                                $sdgGoal,
                                $evStatus,
                                $picName ?: null,
                                $picContact ?: null,
                                $showContact
                            ]
                        );
                    }
                    foreach ($catIds as $cid) {
                        db_exec('INSERT INTO event_event_category (event_id, category_id) VALUES (?, ?)', 'ii', [$eventId, $cid]);
                    }
                    foreach ($audIds as $aid) {
                        db_exec('INSERT INTO event_target_audience (event_id, audience_id) VALUES (?, ?)', 'ii', [$eventId, $aid]);
                    }
                });
            } catch (Throwable $saveError) {
                delete_event_cover_file($newCover);
                throw $saveError;
            }
            if ($oldCover !== null && $oldCover !== $coverRef) {
                delete_event_cover_file($oldCover);
            }
            redirect_with_flash('eo.php?tab=events', 'success', $eventId > 0 ? 'Data Event berhasil disimpan.' : 'Event baru berhasil dibuat.');
        }

        if ($action === 'delete_event') {
            $eventId = (int)($_POST['event_id'] ?? 0);
            $own = db_fetch_one('SELECT event_id, cover_ref FROM event WHERE event_id = ? AND eo_id = ?', 'ii', [$eventId, $uid]);
            if (!$own) throw new RuntimeException('Event tidak ditemukan.');
            $hasRef = db_fetch_one(
                'SELECT
                   (SELECT COUNT(*) FROM proposal WHERE event_id = ?) AS p_cnt,
                   (SELECT COUNT(*) FROM conversation WHERE event_id = ?) AS c_cnt',
                'ii',
                [$eventId, $eventId]
            );
            if ((int)$hasRef['p_cnt'] > 0 || (int)$hasRef['c_cnt'] > 0) {
                throw new RuntimeException('Event yang sudah memiliki proposal atau percakapan tidak dapat dihapus (ubah status ke CLOSED).');
            }
            db_exec('DELETE FROM event WHERE event_id = ? AND eo_id = ?', 'ii', [$eventId, $uid]);
            delete_event_cover_file($own['cover_ref'] ?? null);
            redirect_with_flash('eo.php?tab=events', 'success', 'Event berhasil dihapus.');
        }

        if ($action === 'send_proposal') {
            $eventId = (int)($_POST['event_id'] ?? 0);
            $companyId = (int)($_POST['company_id'] ?? 0);
            $amount = max(0, (int)($_POST['requested_amount'] ?? 0));
            $message = mb_substr(trim((string)($_POST['proposal_message'] ?? '')), 0, 2000);

            $ev = db_fetch_one('SELECT event_id, name, event_status FROM event WHERE event_id = ? AND eo_id = ?', 'ii', [$eventId, $uid]);
            if (!$ev || $ev['event_status'] !== 'PUBLISHED') {
                throw new RuntimeException('Pilih Event berstatus PUBLISHED milik Anda.');
            }
            $cmp = db_fetch_one(
                'SELECT c.user_id, c.name FROM company c JOIN user_account u ON u.user_id = c.user_id WHERE c.user_id = ? AND u.is_active = 1 AND u.verification_status = "VERIFIED"',
                'i',
                [$companyId]
            );
            if (!$cmp) {
                throw new RuntimeException('Perusahaan tujuan tidak ditemukan atau belum terverifikasi.');
            }
            if (empty($_FILES['proposal_pdf']['name'])) {
                throw new RuntimeException('Dokumen proposal PDF wajib diunggah (maks. 5 MB).');
            }
            $uploaded = handle_pdf_upload($_FILES['proposal_pdf']);

            $newPropId = db_transaction(function () use ($eventId, $companyId, $amount, $message, $uploaded, $ev, $user) {
                $propId = db_insert(
                    'INSERT INTO proposal (event_id, company_id, requested_amount, proposal_message, status, document_ref, document_name, sent_at)
                     VALUES (?, ?, ?, ?, "NEW", ?, ?, NOW())',
                    'iiisss',
                    [$eventId, $companyId, $amount, $message ?: null, $uploaded['document_ref'], $uploaded['document_name']]
                );
                $notifText = $user['name'] . ' mengirimkan proposal PDF untuk event ' . $ev['name'] . '.';
                db_exec(
                    'INSERT INTO notification (recipient_id, type, proposal_id, message_text, is_read, created_at)
                     VALUES (?, "PROPOSAL_RECEIVED", ?, ?, 0, NOW())',
                    'iis',
                    [$companyId, $propId, mb_substr($notifText, 0, 500)]
                );
                return $propId;
            });

            redirect_with_flash('eo.php?tab=proposals&id=' . $newPropId, 'success', 'Proposal PDF berhasil dikirim ke ' . $cmp['name'] . ' (Status: NEW).');
        }

        if ($action === 'decide_partner_logo') {
            $proposalId = (int)($_POST['proposal_id'] ?? 0);
            $decision = ($_POST['decision'] ?? '') === 'APPROVED' ? 'APPROVED' : 'DECLINED';
            $row = db_fetch_one(
                'SELECT a.proposal_id FROM partner_display_approval a
                 JOIN proposal p ON p.proposal_id = a.proposal_id
                 JOIN event e ON e.event_id = p.event_id
                 WHERE a.proposal_id = ? AND e.eo_id = ? AND p.status = "ACCEPTED"',
                'ii',
                [$proposalId, $uid]
            );
            if (!$row) {
                throw new RuntimeException('Permintaan Partner Kami tidak valid.');
            }
            db_exec(
                'UPDATE partner_display_approval SET status = ?, decided_at = NOW() WHERE proposal_id = ?',
                'si',
                [$decision, $proposalId]
            );
            $msg = $decision === 'APPROVED'
                ? 'Logo organisasi Anda disetujui tampil pada section Partner Kami di profil Company.'
                : 'Permintaan tampilan logo Partner Kami ditolak.';
            redirect_with_flash('eo.php?tab=partner_approvals', 'success', $msg);
        }
    } catch (Throwable $e) {
        redirect_with_flash('eo.php?tab=' . $tab, 'danger', $e->getMessage());
    }
}

$tabTitles = ['dashboard' => 'Dashboard EO', 'discover' => 'Cari Company', 'events' => 'Event Saya', 'proposals' => 'Proposal Terkirim', 'partner_approvals' => 'Partner Kami', 'messages' => 'Diskusi', 'saved' => 'Company Tersimpan', 'notifications' => 'Notifikasi', 'profile' => 'Edit Profil'];
$pageTitle = ($tabTitles[$tab] ?? 'Workspace EO') . ' · SponSort';
$bodyClass = 'role-eo';
$isWorkspace = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';

$viewFile = __DIR__ . '/views/eo/' . $tab . '.php';
if (in_array($tab, ['messages', 'notifications', 'profile'], true)) {
    $viewFile = __DIR__ . '/views/shared/' . $tab . '.php';
}
require $viewFile;

require __DIR__ . '/includes/footer.php';
