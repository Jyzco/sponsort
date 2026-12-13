<?php
// Dipanggil oleh eo.php dan company.php sebelum HTML dirender agar redirect 303 & recovery form aman.
function handle_shared_workspace_post(array $user, string $tab, array &$formState): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    require_csrf();

    $uid = (int)$user['user_id'];
    $role = (string)$user['role'];
    $isCmp = $role === 'COMPANY';
    $baseUrl = role_workspace_url($role);
    $action = (string)($_POST['action'] ?? '');

    if ($tab === 'notifications' && $action === 'mark_all_read') {
        try {
            db_exec('UPDATE notification SET is_read = 1 WHERE recipient_id = ? AND is_read = 0', 'i', [$uid]);
            redirect_with_flash($baseUrl . '?tab=notifications', 'success', 'Semua notifikasi ditandai sudah dibaca.', 303);
        } catch (Throwable $e) {
            app_log_error('db', 'mark_all_read', $e->getMessage());
            redirect_with_flash($baseUrl . '?tab=notifications', 'danger', 'Gagal memperbarui status notifikasi. Silakan coba lagi.', 303);
        }
    }

    if ($tab !== 'profile') {
        return;
    }

    // Proses pembaruan profil organisasi, logo, dan preferensi minimal (3+2).
    if ($action === 'update_profile') {
        $profile = $user['profile'] ?? [];
        $rawName = trim((string)($_POST['name'] ?? ''));
        $rawType = (string)($_POST['type_or_industry_id'] ?? '');
        $typeOrInd = parse_strict_nonneg_int($rawType, 999999999) ?? 0;
        $rawLocation = trim((string)($_POST['location'] ?? ''));
        $rawDescription = trim((string)($_POST['description'] ?? ''));
        $rawWebsite = trim((string)($_POST['website'] ?? ''));
        $rawSocial = trim((string)($_POST['social_media'] ?? ''));
        $rawPicName = trim((string)($_POST['pic_name'] ?? ''));
        $rawPicContact = trim((string)($_POST['pic_contact'] ?? ''));
        $showContact = !empty($_POST['show_contact']) ? 1 : 0;

        $old = [
            'name' => $rawName,
            'type_or_industry_id' => $typeOrInd,
            'location' => $rawLocation,
            'description' => $rawDescription,
            'website' => $rawWebsite,
            'social_media' => $rawSocial,
            'pic_name' => $rawPicName,
            'pic_contact' => $rawPicContact,
            'show_contact' => $showContact,
        ];
        $errors = [];

        if ($rawName === '') {
            $errors['name'] = 'Nama organisasi wajib diisi.';
        } elseif (mb_strlen($rawName) > 150) {
            $errors['name'] = 'Nama organisasi maksimal 150 karakter.';
        }

        if ($typeOrInd <= 0) {
            $errors['type_or_industry_id'] = $isCmp ? 'Pilih industri yang valid.' : 'Pilih tipe organisasi yang valid.';
        } else {
            $validType = $isCmp
                ? db_fetch_one('SELECT industry_id FROM industry WHERE industry_id = ? AND is_active = 1 LIMIT 1', 'i', [$typeOrInd])
                : db_fetch_one('SELECT organization_type_id FROM organization_type WHERE organization_type_id = ? AND is_active = 1 LIMIT 1', 'i', [$typeOrInd]);
            if (!$validType) {
                $errors['type_or_industry_id'] = ($isCmp ? 'Industri' : 'Tipe organisasi') . ' tidak tersedia atau nonaktif.';
            }
        }

        if ($rawLocation === '') {
            $errors['location'] = 'Kota wajib diisi.';
        } elseif (mb_strlen($rawLocation) > 100) {
            $errors['location'] = 'Kota maksimal 100 karakter.';
        }

        if ($rawDescription === '') {
            $errors['description'] = 'Deskripsi profil wajib diisi.';
        } elseif (mb_strlen($rawDescription) > 2000) {
            $errors['description'] = 'Deskripsi maksimal 2000 karakter.';
        }

        if ($rawWebsite !== '') {
            if (mb_strlen($rawWebsite) > 500) {
                $errors['website'] = 'URL website maksimal 500 karakter.';
            } else {
                $scheme = strtolower((string)parse_url($rawWebsite, PHP_URL_SCHEME));
                if (!filter_var($rawWebsite, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                    $errors['website'] = 'Format URL website harus diawali http:// atau https://.';
                }
            }
        }

        if (mb_strlen($rawSocial) > 500) {
            $errors['social_media'] = 'Media sosial maksimal 500 karakter.';
        }
        if (mb_strlen($rawPicName) > 150) {
            $errors['pic_name'] = 'Nama PIC maksimal 150 karakter.';
        }
        if (mb_strlen($rawPicContact) > 150) {
            $errors['pic_contact'] = 'Kontak PIC maksimal 150 karakter.';
        }

        $logoRef = $profile['logo_ref'] ?? null;
        $newLogo = null;
        $hasLogoUpload = isset($_FILES['logo_file']) && (
            ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            || (string)($_FILES['logo_file']['name'] ?? '') !== ''
        );

        if ($hasLogoUpload) {
            if (!empty($errors)) {
                $errors['logo_file'] = 'File logo tidak tersimpan karena ada isian yang belum valid. Silakan pilih ulang logo.';
            } else {
                try {
                    $newLogo = handle_logo_upload($_FILES['logo_file']);
                    $logoRef = $newLogo;
                } catch (Throwable $uploadErr) {
                    $errors['logo_file'] = $uploadErr->getMessage();
                }
            }
        }

        if (!empty($errors)) {
            $formState['profile_old'] = $old;
            $formState['profile_errors'] = $errors;
            return;
        }

        try {
            if ($isCmp) {
                db_exec(
                    'UPDATE company SET name = ?, industry_id = ?, description = ?, location = ?, logo_ref = ?, website = ?, social_media = ?, pic_name = ?, pic_contact = ?, show_contact = ? WHERE user_id = ?',
                    'sisssssssii',
                    [$rawName, $typeOrInd, $rawDescription, $rawLocation, $logoRef, $rawWebsite ?: null, $rawSocial ?: null, $rawPicName ?: null, $rawPicContact ?: null, $showContact, $uid]
                );
            } else {
                db_exec(
                    'UPDATE event_organizer SET name = ?, organization_type_id = ?, description = ?, location = ?, logo_ref = ?, website = ?, social_media = ?, pic_name = ?, pic_contact = ?, show_contact = ? WHERE user_id = ?',
                    'sisssssssii',
                    [$rawName, $typeOrInd, $rawDescription, $rawLocation, $logoRef, $rawWebsite ?: null, $rawSocial ?: null, $rawPicName ?: null, $rawPicContact ?: null, $showContact, $uid]
                );
            }
        } catch (Throwable $dbErr) {
            // Hapus hanya file baru yang belum terikat di DB; logo lama tetap aman.
            delete_logo_file($newLogo);
            app_log_error('db', 'update_profile', $dbErr->getMessage());
            $formState['profile_old'] = $old;
            $formState['profile_errors'] = ['form' => 'Gagal menyimpan perubahan profil. Silakan coba lagi.'];
            return;
        }

        $_SESSION['clear_drafts'][] = 'profileForm';
        redirect_with_flash($baseUrl . '?tab=profile', 'success', 'Profil organisasi berhasil diperbarui.', 303);
    }

    if ($action === 'update_preferences') {
        $rawA = is_array($_POST['pref_a'] ?? null) ? $_POST['pref_a'] : [];
        $rawB = is_array($_POST['pref_b'] ?? null) ? $_POST['pref_b'] : [];

        $activeA = array_map('intval', array_column(
            $isCmp
                ? db_fetch_all('SELECT interest_id AS id FROM sponsorship_interest WHERE is_active = 1')
                : db_fetch_all('SELECT category_id AS id FROM event_category WHERE is_active = 1'),
            'id'
        ));
        $activeB = array_map('intval', array_column(
            $isCmp
                ? db_fetch_all('SELECT objective_id AS id FROM sponsorship_objective WHERE is_active = 1')
                : db_fetch_all('SELECT audience_id AS id FROM target_audience WHERE is_active = 1'),
            'id'
        ));

        $prefA = [];
        $invalidA = false;
        foreach ($rawA as $item) {
            $id = parse_strict_nonneg_int($item, 999999999);
            if ($id === null || $id <= 0 || !in_array($id, $activeA, true)) {
                $invalidA = true;
            } elseif (!in_array($id, $prefA, true)) {
                $prefA[] = $id;
            }
        }

        $prefB = [];
        $invalidB = false;
        foreach ($rawB as $item) {
            $id = parse_strict_nonneg_int($item, 999999999);
            if ($id === null || $id <= 0 || !in_array($id, $activeB, true)) {
                $invalidB = true;
            } elseif (!in_array($id, $prefB, true)) {
                $prefB[] = $id;
            }
        }

        $prefErrors = [];
        if ($invalidA) {
            $prefErrors['pref_a'] = 'Terdapat pilihan utama yang tidak valid atau nonaktif.';
        } elseif (count($prefA) < 3) {
            $prefErrors['pref_a'] = $isCmp
                ? 'Pilih minimal 3 minat sponsorship.'
                : 'Pilih minimal 3 kategori Event.';
        }

        if ($invalidB) {
            $prefErrors['pref_b'] = 'Terdapat pilihan pendukung yang tidak valid atau nonaktif.';
        } elseif (count($prefB) < 2) {
            $prefErrors['pref_b'] = $isCmp
                ? 'Pilih minimal 2 tujuan sponsorship.'
                : 'Pilih minimal 2 target audiens.';
        }

        if (!empty($prefErrors)) {
            $formState['pref_old'] = ['pref_a' => $prefA, 'pref_b' => $prefB];
            $formState['pref_errors'] = $prefErrors;
            return;
        }

        try {
            db_transaction(function () use ($isCmp, $uid, $prefA, $prefB) {
                if ($isCmp) {
                    db_exec('DELETE FROM company_interest WHERE company_id = ?', 'i', [$uid]);
                    db_exec('DELETE FROM company_objective WHERE company_id = ?', 'i', [$uid]);
                    foreach ($prefA as $id) {
                        db_exec('INSERT INTO company_interest (company_id, interest_id) VALUES (?, ?)', 'ii', [$uid, $id]);
                    }
                    foreach ($prefB as $id) {
                        db_exec('INSERT INTO company_objective (company_id, objective_id) VALUES (?, ?)', 'ii', [$uid, $id]);
                    }
                } else {
                    db_exec('DELETE FROM eo_event_category WHERE eo_id = ?', 'i', [$uid]);
                    db_exec('DELETE FROM eo_target_audience WHERE eo_id = ?', 'i', [$uid]);
                    foreach ($prefA as $id) {
                        db_exec('INSERT INTO eo_event_category (eo_id, category_id) VALUES (?, ?)', 'ii', [$uid, $id]);
                    }
                    foreach ($prefB as $id) {
                        db_exec('INSERT INTO eo_target_audience (eo_id, audience_id) VALUES (?, ?)', 'ii', [$uid, $id]);
                    }
                }
            });
        } catch (Throwable $dbErr) {
            app_log_error('db', 'update_preferences', $dbErr->getMessage());
            $formState['pref_old'] = ['pref_a' => $prefA, 'pref_b' => $prefB];
            $formState['pref_errors'] = ['form' => 'Gagal menyimpan preferensi. Data lama Anda tetap dipertahankan.'];
            return;
        }

        redirect_with_flash($baseUrl . '?tab=profile', 'success', 'Preferensi pencocokan berhasil disimpan.', 303);
    }
}
