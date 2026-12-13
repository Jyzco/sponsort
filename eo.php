<?php
// Controller workspace EO: kelola event, pengajuan proposal, dan izin logo partner.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/workspace_actions.php';

$user = require_role('EO');
$uid = (int)$user['user_id'];
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'discover', 'events', 'proposals', 'partner_approvals', 'messages', 'saved', 'notifications', 'profile'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

$formState = [];

if (is_post_max_size_exceeded()) {
    http_response_code(413);
    $formState['oversize_error'] = match ($tab) {
        'events' => 'Ukuran unggahan melebihi batas server. Pastikan foto Event maksimal 5 MB.',
        'discover' => 'Ukuran unggahan melebihi batas server. Pastikan file Proposal PDF maksimal 5 MB.',
        'profile' => 'Ukuran unggahan melebihi batas server. Pastikan logo maksimal 2 MB.',
        default => 'Ukuran unggahan melebihi batas kapasitas request server.',
    };
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($tab, ['profile', 'notifications'], true)) {
    handle_shared_workspace_post($user, $tab, $formState);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if (!is_verified_user($user)) {
        redirect_with_flash('eo.php?tab=' . $tab, 'danger', 'Akun EO Anda berstatus ' . $user['verification_status'] . '. Fitur ini terbuka setelah verifikasi Admin.', 303);
    }

    // Simpan atau perbarui data event beserta kategori, audiens, dan foto cover.
    if ($action === 'save_event_item') {
        $eventId = parse_strict_nonneg_int($_POST['event_id'] ?? '0', 999999999) ?? 0;
        $tokenScope = 'event_' . $eventId;
        if (!peek_form_token($tokenScope)) {
            redirect_with_flash('eo.php?tab=events', 'info', 'Pengiriman formulir sebelumnya sudah diproses atau kedaluwarsa.', 303);
        }

        $ownRow = null;
        if ($eventId > 0) {
            $ownRow = db_fetch_one('SELECT event_id, cover_ref FROM event WHERE event_id = ? AND eo_id = ? LIMIT 1', 'ii', [$eventId, $uid]);
            if (!$ownRow) {
                redirect_with_flash('eo.php?tab=events', 'danger', 'Event tidak ditemukan atau bukan milik Anda.', 303);
            }
        }

        $rawName = trim((string)($_POST['name'] ?? ''));
        $rawStart = trim((string)($_POST['start_date'] ?? ''));
        $rawEnd = trim((string)($_POST['end_date'] ?? ''));
        $rawLocation = trim((string)($_POST['location'] ?? ''));
        $rawDesc = trim((string)($_POST['description'] ?? ''));
        $rawMode = (string)($_POST['sponsorship_mode'] ?? '');
        $rawFunding = trim((string)($_POST['funding_target'] ?? ''));
        $rawAttendees = trim((string)($_POST['estimated_attendees'] ?? ''));
        $rawSpType = trim((string)($_POST['sponsorship_type'] ?? ''));
        $rawBenefits = trim((string)($_POST['benefits'] ?? ''));
        $rawReq = trim((string)($_POST['requirements'] ?? ''));
        $rawCriteria = trim((string)($_POST['event_criteria'] ?? ''));
        $rawSdg = (string)($_POST['sdg_goal'] ?? '');
        $rawStatus = (string)($_POST['event_status'] ?? '');
        $rawPicName = trim((string)($_POST['pic_name'] ?? ''));
        $rawPicContact = trim((string)($_POST['pic_contact'] ?? ''));
        $showContact = !empty($_POST['show_contact']) ? 1 : 0;
        $removeCover = !empty($_POST['remove_cover']) ? 1 : 0;

        $rawCats = is_array($_POST['categories'] ?? null) ? $_POST['categories'] : [];
        $rawAuds = is_array($_POST['audiences'] ?? null) ? $_POST['audiences'] : [];
        $activeCatIds = array_map('intval', array_column(db_fetch_all('SELECT category_id FROM event_category WHERE is_active = 1'), 'category_id'));
        $activeAudIds = array_map('intval', array_column(db_fetch_all('SELECT audience_id FROM target_audience WHERE is_active = 1'), 'audience_id'));

        $catIds = [];
        $invalidCat = false;
        foreach ($rawCats as $c) {
            $cid = parse_strict_nonneg_int($c, 999999999);
            if ($cid === null || $cid <= 0 || !in_array($cid, $activeCatIds, true)) {
                $invalidCat = true;
            } elseif (!in_array($cid, $catIds, true)) {
                $catIds[] = $cid;
            }
        }

        $audIds = [];
        $invalidAud = false;
        foreach ($rawAuds as $a) {
            $aid = parse_strict_nonneg_int($a, 999999999);
            if ($aid === null || $aid <= 0 || !in_array($aid, $activeAudIds, true)) {
                $invalidAud = true;
            } elseif (!in_array($aid, $audIds, true)) {
                $audIds[] = $aid;
            }
        }

        $old = [
            'event_id' => $eventId,
            'name' => $rawName,
            'start_date' => $rawStart,
            'end_date' => $rawEnd,
            'location' => $rawLocation,
            'description' => $rawDesc,
            'sponsorship_mode' => $rawMode,
            'funding_target' => $rawFunding,
            'estimated_attendees' => $rawAttendees,
            'sponsorship_type' => $rawSpType,
            'benefits' => $rawBenefits,
            'requirements' => $rawReq,
            'event_criteria' => $rawCriteria,
            'sdg_goal' => $rawSdg,
            'event_status' => $rawStatus,
            'pic_name' => $rawPicName,
            'pic_contact' => $rawPicContact,
            'show_contact' => $showContact,
            'remove_cover' => $removeCover,
            'categories' => $catIds,
            'audiences' => $audIds,
        ];
        $errors = [];

        if ($rawName === '') {
            $errors['name'] = 'Nama Event wajib diisi.';
        } elseif (mb_strlen($rawName) > 150) {
            $errors['name'] = 'Nama Event maksimal 150 karakter.';
        }

        if ($rawDesc === '') {
            $errors['description'] = 'Deskripsi Event wajib diisi.';
        } elseif (mb_strlen($rawDesc) > 2000) {
            $errors['description'] = 'Deskripsi Event maksimal 2000 karakter.';
        }

        if ($rawLocation === '') {
            $errors['location'] = 'Kota penyelenggaraan wajib diisi.';
        } elseif (mb_strlen($rawLocation) > 100) {
            $errors['location'] = 'Kota maksimal 100 karakter.';
        }

        $validStart = is_valid_calendar_date($rawStart);
        $validEnd = is_valid_calendar_date($rawEnd);
        if (!$validStart) {
            $errors['start_date'] = 'Tanggal mulai harus berupa tanggal kalender yang valid.';
        }
        if (!$validEnd) {
            $errors['end_date'] = 'Tanggal selesai harus berupa tanggal kalender yang valid.';
        } elseif ($validStart && $rawEnd < $rawStart) {
            $errors['end_date'] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        }

        if (!in_array($rawMode, ['AGGREGATE', 'SINGLE'], true)) {
            $errors['sponsorship_mode'] = 'Mode sponsorship tidak valid.';
        }
        if (!in_array($rawStatus, ['DRAFT', 'PUBLISHED', 'CLOSED'], true)) {
            $errors['event_status'] = 'Status Event tidak valid.';
        }
        if (!in_array($rawSdg, SDG_GOALS, true)) {
            $errors['sdg_goal'] = 'Pilihan fokus SDG tidak valid.';
        }

        $funding = parse_strict_nonneg_int($rawFunding, 1000000000000);
        if ($funding === null) {
            $errors['funding_target'] = 'Target dana harus berupa angka bulat 0 atau lebih (maks. 1 triliun).';
        }
        $attendees = parse_strict_nonneg_int($rawAttendees, 10000000);
        if ($attendees === null) {
            $errors['estimated_attendees'] = 'Perkiraan peserta harus berupa angka bulat 0 sampai 10.000.000.';
        }

        if (mb_strlen($rawSpType) > 255) {
            $errors['sponsorship_type'] = 'Bentuk sponsorship maksimal 255 karakter.';
        }
        if (mb_strlen($rawCriteria) > 2000) {
            $errors['event_criteria'] = 'Kriteria brand maksimal 2000 karakter.';
        }
        if (mb_strlen($rawBenefits) > 2000) {
            $errors['benefits'] = 'Benefit untuk sponsor maksimal 2000 karakter.';
        }
        if (mb_strlen($rawReq) > 2000) {
            $errors['requirements'] = 'Syarat untuk sponsor maksimal 2000 karakter.';
        }
        if (mb_strlen($rawPicName) > 150) {
            $errors['pic_name'] = 'Nama PIC maksimal 150 karakter.';
        }
        if (mb_strlen($rawPicContact) > 150) {
            $errors['pic_contact'] = 'Kontak PIC maksimal 150 karakter.';
        }

        if ($invalidCat) {
            $errors['categories'] = 'Terdapat pilihan kategori Event yang tidak valid atau nonaktif.';
        } elseif (empty($catIds)) {
            $errors['categories'] = 'Pilih minimal 1 kategori Event.';
        }
        if ($invalidAud) {
            $errors['audiences'] = 'Terdapat pilihan target audiens yang tidak valid atau nonaktif.';
        } elseif (empty($audIds)) {
            $errors['audiences'] = 'Pilih minimal 1 target audiens.';
        }

        $oldCover = $ownRow ? ($ownRow['cover_ref'] ?: null) : null;
        $coverRef = $removeCover ? null : $oldCover;
        $newCover = null;
        $hasCoverUpload = isset($_FILES['event_cover']) && (
            ($_FILES['event_cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            || (string)($_FILES['event_cover']['name'] ?? '') !== ''
        );

        if ($hasCoverUpload) {
            if (!empty($errors)) {
                $errors['event_cover'] = 'Foto Event tidak tersimpan karena isian form belum valid. Silakan pilih ulang foto.';
            } else {
                try {
                    $newCover = handle_event_cover_upload($_FILES['event_cover']);
                    $coverRef = $newCover;
                } catch (Throwable $coverErr) {
                    $errors['event_cover'] = $coverErr->getMessage();
                }
            }
        }

        if (!empty($errors)) {
            $formState['event_old'] = $old;
            $formState['event_errors'] = $errors;
            $tab = 'events';
            if ($eventId > 0) {
                $_GET['edit'] = $eventId;
            } else {
                $_GET['new'] = 1;
            }
        } else {
            try {
                $isEdit = $eventId > 0;
                $savedId = db_transaction(function () use (
                    $eventId,
                    $coverRef,
                    $uid,
                    $rawName,
                    $rawStart,
                    $rawEnd,
                    $rawLocation,
                    $rawDesc,
                    $rawMode,
                    $funding,
                    $attendees,
                    $rawSpType,
                    $rawBenefits,
                    $rawReq,
                    $rawCriteria,
                    $rawSdg,
                    $rawStatus,
                    $rawPicName,
                    $rawPicContact,
                    $showContact,
                    $catIds,
                    $audIds
                ) {
                    if ($eventId > 0) {
                        db_exec(
                            'UPDATE event SET name=?, start_date=?, end_date=?, location=?, description=?, cover_ref=?, sponsorship_mode=?, funding_target=?, estimated_attendees=?, sponsorship_type=?, benefits=?, requirements=?, event_criteria=?, sdg_goal=?, event_status=?, pic_name=?, pic_contact=?, show_contact=? WHERE event_id=? AND eo_id=?',
                            'sssssssiisssssssssii',
                            [
                                $rawName,
                                $rawStart,
                                $rawEnd,
                                $rawLocation,
                                $rawDesc,
                                $coverRef,
                                $rawMode,
                                $funding,
                                $attendees,
                                $rawSpType !== '' ? $rawSpType : null,
                                $rawBenefits !== '' ? $rawBenefits : null,
                                $rawReq !== '' ? $rawReq : null,
                                $rawCriteria !== '' ? $rawCriteria : null,
                                $rawSdg,
                                $rawStatus,
                                $rawPicName !== '' ? $rawPicName : null,
                                $rawPicContact !== '' ? $rawPicContact : null,
                                $showContact,
                                $eventId,
                                $uid,
                            ]
                        );
                        db_exec('DELETE FROM event_event_category WHERE event_id = ?', 'i', [$eventId]);
                        db_exec('DELETE FROM event_target_audience WHERE event_id = ?', 'i', [$eventId]);
                        $targetId = $eventId;
                    } else {
                        $targetId = db_insert(
                            'INSERT INTO event (eo_id, name, start_date, end_date, location, description, cover_ref, sponsorship_mode, funding_target, estimated_attendees, sponsorship_type, benefits, requirements, event_criteria, sdg_goal, event_status, pic_name, pic_contact, show_contact, created_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                            'isssssssiissssssssi',
                            [
                                $uid,
                                $rawName,
                                $rawStart,
                                $rawEnd,
                                $rawLocation,
                                $rawDesc,
                                $coverRef,
                                $rawMode,
                                $funding,
                                $attendees,
                                $rawSpType !== '' ? $rawSpType : null,
                                $rawBenefits !== '' ? $rawBenefits : null,
                                $rawReq !== '' ? $rawReq : null,
                                $rawCriteria !== '' ? $rawCriteria : null,
                                $rawSdg,
                                $rawStatus,
                                $rawPicName !== '' ? $rawPicName : null,
                                $rawPicContact !== '' ? $rawPicContact : null,
                                $showContact,
                            ]
                        );
                    }
                    foreach ($catIds as $cid) {
                        db_exec('INSERT INTO event_event_category (event_id, category_id) VALUES (?, ?)', 'ii', [$targetId, $cid]);
                    }
                    foreach ($audIds as $aid) {
                        db_exec('INSERT INTO event_target_audience (event_id, audience_id) VALUES (?, ?)', 'ii', [$targetId, $aid]);
                    }
                    return $targetId;
                });

                consume_form_token($tokenScope);
                if ($oldCover !== null && $oldCover !== $coverRef) {
                    delete_event_cover_file($oldCover);
                }
                $_SESSION['clear_drafts'][] = 'eventForm';
                redirect_with_flash(
                    'eo.php?tab=events',
                    'success',
                    $isEdit ? 'Data Event berhasil disimpan.' : 'Event baru berhasil dibuat.',
                    303
                );
            } catch (Throwable $saveErr) {
                delete_event_cover_file($newCover);
                app_log_error('db', 'save_event_item', $saveErr->getMessage());
                $formState['event_old'] = $old;
                $formState['event_errors'] = ['form' => 'Gagal menyimpan data Event ke database. Silakan coba lagi.'];
                $tab = 'events';
                if ($eventId > 0) {
                    $_GET['edit'] = $eventId;
                } else {
                    $_GET['new'] = 1;
                }
            }
        }
    // Hapus event milik EO beserta file cover jika belum terikat proposal.
    } elseif ($action === 'delete_event') {
        $eventId = parse_strict_nonneg_int($_POST['event_id'] ?? '0', 999999999) ?? 0;
        try {
            $own = db_fetch_one('SELECT event_id, cover_ref FROM event WHERE event_id = ? AND eo_id = ? LIMIT 1', 'ii', [$eventId, $uid]);
            if (!$own) {
                throw new RuntimeException('Event tidak ditemukan.');
            }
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
            redirect_with_flash('eo.php?tab=events', 'success', 'Event berhasil dihapus.', 303);
        } catch (RuntimeException $re) {
            redirect_with_flash('eo.php?tab=events', 'danger', $re->getMessage(), 303);
        } catch (Throwable $e) {
            app_log_error('db', 'delete_event', $e->getMessage());
            redirect_with_flash('eo.php?tab=events', 'danger', 'Gagal menghapus Event. Silakan coba lagi.', 303);
        }
    // Kirim proposal PDF baru ke Company dan buka ruang diskusi otomatis.
    } elseif ($action === 'send_proposal') {
        $companyId = parse_strict_nonneg_int($_POST['company_id'] ?? '0', 999999999) ?? 0;
        $tokenScope = 'proposal_' . $companyId;
        if (!peek_form_token($tokenScope)) {
            redirect_with_flash('eo.php?tab=proposals', 'info', 'Pengiriman proposal sebelumnya sudah diproses atau kedaluwarsa.', 303);
        }

        $eventId = parse_strict_nonneg_int($_POST['event_id'] ?? '0', 999999999) ?? 0;
        $rawAmount = trim((string)($_POST['requested_amount'] ?? ''));
        $rawMessage = trim((string)($_POST['proposal_message'] ?? ''));

        $old = [
            'company_id' => $companyId,
            'event_id' => $eventId,
            'requested_amount' => $rawAmount,
            'proposal_message' => $rawMessage,
        ];
        $errors = [];

        $cmp = db_fetch_one(
            'SELECT c.user_id, c.name FROM company c JOIN user_account u ON u.user_id = c.user_id WHERE c.user_id = ? AND u.is_active = 1 AND u.verification_status = "VERIFIED" LIMIT 1',
            'i',
            [$companyId]
        );
        if (!$cmp) {
            redirect_with_flash('eo.php?tab=discover', 'danger', 'Perusahaan tujuan tidak ditemukan atau belum terverifikasi.', 303);
        }

        $ev = $eventId > 0
            ? db_fetch_one('SELECT event_id, name, event_status FROM event WHERE event_id = ? AND eo_id = ? LIMIT 1', 'ii', [$eventId, $uid])
            : null;
        if (!$ev || $ev['event_status'] !== 'PUBLISHED') {
            $errors['event_id'] = 'Pilih Event berstatus Dipublikasikan milik Anda.';
        }

        $amount = parse_strict_nonneg_int($rawAmount, 1000000000000);
        if ($amount === null) {
            $errors['requested_amount'] = 'Nominal pengajuan harus berupa angka bulat 0 atau lebih (maks. 1 triliun).';
        }
        if (mb_strlen($rawMessage) > 2000) {
            $errors['proposal_message'] = 'Pesan pengantar maksimal 2000 karakter.';
        }

        $hasPdfUpload = isset($_FILES['proposal_pdf']) && (
            ($_FILES['proposal_pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            || (string)($_FILES['proposal_pdf']['name'] ?? '') !== ''
        );

        $uploaded = null;
        if (!$hasPdfUpload) {
            $errors['proposal_pdf'] = 'Dokumen proposal PDF wajib diunggah (maks. 5 MB).';
        } elseif (!empty($errors)) {
            $errors['proposal_pdf'] = 'Silakan pilih ulang file PDF setelah memperbaiki isian di atas.';
        } else {
            try {
                $uploaded = handle_pdf_upload($_FILES['proposal_pdf']);
            } catch (Throwable $pdfErr) {
                $errors['proposal_pdf'] = $pdfErr->getMessage();
            }
        }

        if (!empty($errors)) {
            $formState['proposal_old'] = $old;
            $formState['proposal_errors'] = $errors;
            $tab = 'discover';
            $_GET['company_id'] = $companyId;
        } else {
            try {
                $newPropId = db_transaction(function () use ($eventId, $companyId, $amount, $rawMessage, $uploaded, $ev, $user) {
                    $propId = db_insert(
                        'INSERT INTO proposal (event_id, company_id, requested_amount, proposal_message, status, document_ref, document_name, sent_at)
                         VALUES (?, ?, ?, ?, "NEW", ?, ?, NOW())',
                        'iiisss',
                        [$eventId, $companyId, $amount, $rawMessage !== '' ? $rawMessage : null, $uploaded['document_ref'], $uploaded['document_name']]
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

                consume_form_token($tokenScope);
                $_SESSION['clear_drafts'][] = 'proposalForm';
                redirect_with_flash(
                    'eo.php?tab=proposals&id=' . $newPropId,
                    'success',
                    'Proposal PDF berhasil dikirim ke ' . $cmp['name'] . ' (Status: NEW).',
                    303
                );
            } catch (Throwable $dbErr) {
                delete_proposal_file($uploaded['document_ref'] ?? null);
                app_log_error('db', 'send_proposal', $dbErr->getMessage());
                $formState['proposal_old'] = $old;
                $formState['proposal_errors'] = ['form' => 'Gagal menyimpan proposal ke database. Silakan coba lagi.'];
                $tab = 'discover';
                $_GET['company_id'] = $companyId;
            }
        }
    // Setujui atau tolak permintaan tampilnya logo EO di bagian Partner Kami.
    } elseif ($action === 'decide_partner_logo') {
        $proposalId = parse_strict_nonneg_int($_POST['proposal_id'] ?? '0', 999999999) ?? 0;
        $decision = (string)($_POST['decision'] ?? '');
        try {
            if (!in_array($decision, ['APPROVED', 'DECLINED'], true)) {
                throw new RuntimeException('Keputusan Partner Kami tidak valid.');
            }
            $row = db_fetch_one(
                'SELECT a.proposal_id, a.status AS approval_status FROM partner_display_approval a
                 JOIN proposal p ON p.proposal_id = a.proposal_id
                 JOIN event e ON e.event_id = p.event_id
                 WHERE a.proposal_id = ? AND e.eo_id = ? AND p.status = "ACCEPTED" LIMIT 1',
                'ii',
                [$proposalId, $uid]
            );
            if (!$row) {
                throw new RuntimeException('Permintaan Partner Kami tidak ditemukan atau bukan milik Anda.');
            }
            if ($row['approval_status'] !== 'PENDING') {
                redirect_with_flash('eo.php?tab=partner_approvals', 'warn', 'Permintaan Partner Kami tersebut sudah diputuskan sebelumnya.', 303);
            }
            $affected = db_exec(
                'UPDATE partner_display_approval SET status = ?, decided_at = NOW() WHERE proposal_id = ? AND status = "PENDING"',
                'si',
                [$decision, $proposalId]
            );
            if ($affected !== 1) {
                redirect_with_flash('eo.php?tab=partner_approvals', 'warn', 'Permintaan Partner Kami tersebut sudah diputuskan sebelumnya.', 303);
            }
            $msg = $decision === 'APPROVED'
                ? 'Logo organisasi Anda disetujui tampil pada section Partner Kami di profil Company.'
                : 'Permintaan tampilan logo Partner Kami ditolak.';
            redirect_with_flash('eo.php?tab=partner_approvals', 'success', $msg, 303);
        } catch (RuntimeException $re) {
            redirect_with_flash('eo.php?tab=partner_approvals', 'danger', $re->getMessage(), 303);
        } catch (Throwable $e) {
            app_log_error('db', 'decide_partner_logo', $e->getMessage());
            redirect_with_flash('eo.php?tab=partner_approvals', 'danger', 'Gagal memproses keputusan Partner Kami.', 303);
        }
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
