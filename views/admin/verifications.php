<?php
// View antrean verifikasi akun EO/Company dan toggle status aktif pengguna.
$accounts = db_fetch_all(
  'SELECT u.user_id, u.email, u.role, u.is_active, u.verification_status, u.verified_at, u.rejection_reason, u.created_at,
            COALESCE(eo.name, cmp.name, u.display_name) AS org_name,
            COALESCE(eo.logo_ref, cmp.logo_ref) AS org_logo,
            COALESCE(eo.location, cmp.location, "-") AS org_location,
            COALESCE(ot.name, ind.name, "Platform Admin") AS org_category
     FROM user_account u
     LEFT JOIN event_organizer eo ON eo.user_id = u.user_id AND u.role = "EO"
     LEFT JOIN organization_type ot ON ot.organization_type_id = eo.organization_type_id
     LEFT JOIN company cmp ON cmp.user_id = u.user_id AND u.role = "COMPANY"
     LEFT JOIN industry ind ON ind.industry_id = cmp.industry_id
     WHERE u.role <> "ADMIN"
     ORDER BY FIELD(u.verification_status, "PENDING", "VERIFIED", "REJECTED"), u.created_at DESC'
);
?>

<div class="page-head">
  <div>
    <h1>Verifikasi akun</h1>
    <p>Tinjau akun yang menunggu verifikasi. Sebelum diverifikasi, akun belum bisa membuat Event, mengirim proposal, atau membuka Diskusi.</p>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Organisasi</th>
          <th>Peran</th>
          <th>Kota</th>
          <th>Verifikasi</th>
          <th>Akun</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($accounts as $acc): ?>
          <tr>
            <td>
              <div class="row gap-12" style="flex-wrap:nowrap">
                <?= entity_avatar($acc['org_name'], $acc['org_logo'] ?? null) ?>
                <div>
                  <strong><?= e($acc['org_name']) ?></strong>
                  <div class="small muted"><?= e($acc['email']) ?></div>
                  <?php if (!empty($acc['rejection_reason'])): ?>
                    <div class="small text-danger">Alasan: <?= e($acc['rejection_reason']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td>
              <span class="pill pill-info pill-xs"><?= $acc['role'] === 'COMPANY' ? 'Company' : 'EO' ?></span>
              <div class="small muted mt-4"><?= e($acc['org_category']) ?></div>
            </td>
            <td class="small"><?= e($acc['org_location']) ?></td>
            <td><?= status_badge($acc['verification_status']) ?></td>
            <td>
              <span class="pill <?= (int)$acc['is_active'] === 1 ? 'pill-accepted' : 'pill-muted' ?> pill-xs">
                <?= (int)$acc['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
            <td class="text-right">
              <div class="row gap-8 justify-end wrap">
                <?php if ($acc['verification_status'] !== 'VERIFIED'): ?>
                  <form method="post" action="admin.php?tab=verifications">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify_account" />
                    <input type="hidden" name="user_id" value="<?= (int)$acc['user_id'] ?>" />
                    <input type="hidden" name="decision" value="VERIFIED" />
                    <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
                  </form>
                <?php endif; ?>

                <?php if ($acc['verification_status'] !== 'REJECTED'): ?>
                  <button type="button" class="btn btn-reject btn-sm"
                    onclick="openRejectUserModal(<?= (int)$acc['user_id'] ?>, '<?= e(addslashes($acc['org_name'])) ?>')">
                    Tolak
                  </button>
                <?php endif; ?>

                <form method="post" action="admin.php?tab=verifications">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_active" />
                  <input type="hidden" name="user_id" value="<?= (int)$acc['user_id'] ?>" />
                  <button type="submit" class="btn btn-light btn-sm">
                    <?= (int)$acc['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>