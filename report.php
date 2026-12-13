<?php
// Halaman laporan cetak resmi (bukti proposal, ringkasan kesepakatan, dan daftar belum direspons).
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login();
$uid = (int)$user['user_id'];
$role = $user['role'];
$type = $_GET['type'] ?? 'unresponded';
$id = (int)($_GET['id'] ?? 0);

$pageTitle = 'SponSort · Laporan Resmi';
$bodyClass = 'report-body';
require __DIR__ . '/includes/header.php';
?>

<main class="report-container" id="konten">
  <div class="report-toolbar no-print">
    <a href="<?= e(role_workspace_url($role)) ?>" class="btn btn-light btn-sm"><?= icon('arrow-left', 18) ?>Kembali ke Workspace</a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><?= icon('printer', 18) ?>Cetak / Simpan PDF</button>
  </div>

  <div class="report-sheet">
    <div class="report-header">
      <div>
        <?= brand_logo('index.php') ?>
        <div class="small muted mt-4">Platform pencarian dan pengajuan sponsorship</div>
      </div>
      <div class="text-right small muted">
        <div>Dicetak: <?= format_date_id(date('Y-m-d H:i:s'), true) ?></div>
        <div>Oleh: <?= e($user['name']) ?> (<?= $role === 'COMPANY' ? 'Company' : ($role === 'ADMIN' ? 'Admin' : 'EO') ?>)</div>
      </div>
    </div>

    <?php if ($type === 'proposal_receipt' || $type === 'agreement_summary'):
      $prop = db_fetch_one(
        'SELECT p.*, e.name AS event_name, e.start_date, e.end_date, e.location AS event_location, e.sponsorship_mode, e.sdg_goal,
                  e.eo_id, eo.name AS eo_name, eo.location AS eo_location,
                  cmp.name AS company_name, cmp.location AS company_location, ind.name AS industry_name,
                  rr.label AS reason_label
           FROM proposal p
           JOIN event e ON e.event_id = p.event_id
           JOIN event_organizer eo ON eo.user_id = e.eo_id
           JOIN company cmp ON cmp.user_id = p.company_id
           JOIN industry ind ON ind.industry_id = cmp.industry_id
           LEFT JOIN response_reason rr ON rr.reason_id = p.response_reason_id
           WHERE p.proposal_id = ? LIMIT 1',
        'i',
        [$id]
      );
      $allowed = $prop && ($role === 'ADMIN' || ($role === 'EO' && (int)$prop['eo_id'] === $uid) || ($role === 'COMPANY' && (int)$prop['company_id'] === $uid));
      if (!$allowed):
    ?>
        <div class="alert-banner alert-danger">Laporan tidak ditemukan atau Anda tidak berwenang mengakses dokumen ini.</div>
      <?php else: ?>
        <h1 class="report-title">
          <?= $type === 'agreement_summary' ? 'Berita Acara Ringkasan Kesepakatan Sponsorship' : 'Bukti Pengajuan Proposal Sponsorship' ?>
        </h1>
        <p class="small muted">Nomor Referensi Proposal: <span class="mono">#PROP-<?= str_pad((string)$prop['proposal_id'], 5, '0', STR_PAD_LEFT) ?></span></p>

        <table class="data-table report-kv mt-14">
          <tbody>
            <tr>
              <th>Nama Event</th>
              <td><strong><?= e($prop['event_name']) ?></strong></td>
            </tr>
            <tr>
              <th>Tanggal &amp; Kota Event</th>
              <td><?= format_date_id($prop['start_date']) ?> s.d. <?= format_date_id($prop['end_date']) ?> &middot; <?= e($prop['event_location']) ?></td>
            </tr>
            <tr>
              <th>Fokus SDG &amp; Mode</th>
              <td><?= e($prop['sdg_goal']) ?> &middot; <?= e($prop['sponsorship_mode']) ?> MODE</td>
            </tr>
            <tr>
              <th>Event Organizer (Pengirim)</th>
              <td><?= e($prop['eo_name']) ?> (<?= e($prop['eo_location']) ?>)</td>
            </tr>
            <tr>
              <th>Perusahaan (Penerima)</th>
              <td><?= e($prop['company_name']) ?> &mdash; <?= e($prop['industry_name']) ?> (<?= e($prop['company_location']) ?>)</td>
            </tr>
            <tr>
              <th>Nominal Pengajuan</th>
              <td class="mono"><strong><?= format_rupiah($prop['requested_amount']) ?></strong></td>
            </tr>
            <tr>
              <th>Dokumen Proposal PDF</th>
              <td class="mono"><?= e($prop['document_name']) ?></td>
            </tr>
            <tr>
              <th>Status terkini</th>
              <td><?= status_badge($prop['status']) ?></td>
            </tr>
            <tr>
              <th>Waktu Pengiriman</th>
              <td><?= format_date_id($prop['sent_at'], true) ?></td>
            </tr>
            <tr>
              <th>Waktu Dibuka Company</th>
              <td><?= $prop['opened_at'] ? format_date_id($prop['opened_at'], true) : 'Belum dibuka' ?></td>
            </tr>
            <?php if ($prop['responded_at']): ?>
              <tr>
                <th>Waktu Keputusan</th>
                <td><?= format_date_id($prop['responded_at'], true) ?></td>
              </tr>
              <tr>
                <th>Alasan / Catatan</th>
                <td><?= e($prop['reason_label'] ?: '-') ?><?= !empty($prop['response_note']) ? ' - ' . e($prop['response_note']) : '' ?></td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>

        <p class="small muted mt-16">
          Catatan Scope SponSort: Dokumen ini merupakan catatan resmi proses discovery dan respons proposal di platform SponSort. Perjanjian legal, invoice, dan transaksi finansial dilanjutkan secara langsung oleh kedua belah pihak di luar platform.
        </p>
      <?php endif; ?>

    <?php else: // Laporan daftar proposal aktif yang belum mendapat keputusan final ?>
      if ($role === 'EO') {
        $rows = db_fetch_all(
          'SELECT p.*, e.name AS event_name, cmp.name AS partner_name
               FROM proposal p JOIN event e ON e.event_id = p.event_id JOIN company cmp ON cmp.user_id = p.company_id
               WHERE e.eo_id = ? AND p.status IN ("NEW", "IN_REVIEW") ORDER BY p.sent_at ASC',
          'i',
          [$uid]
        );
      } elseif ($role === 'COMPANY') {
        $rows = db_fetch_all(
          'SELECT p.*, e.name AS event_name, eo.name AS partner_name
               FROM proposal p JOIN event e ON e.event_id = p.event_id JOIN event_organizer eo ON eo.user_id = e.eo_id
               WHERE p.company_id = ? AND p.status IN ("NEW", "IN_REVIEW") ORDER BY p.sent_at ASC',
          'i',
          [$uid]
        );
      } else {
        $rows = db_fetch_all(
          'SELECT p.*, e.name AS event_name, CONCAT(eo.name, " -> ", cmp.name) AS partner_name
               FROM proposal p JOIN event e ON e.event_id = p.event_id JOIN event_organizer eo ON eo.user_id = e.eo_id JOIN company cmp ON cmp.user_id = p.company_id
               WHERE p.status IN ("NEW", "IN_REVIEW") ORDER BY p.sent_at ASC'
        );
      }
    ?>
      <h1 class="report-title">Laporan Proposal Belum Direspons (Baru dan Ditinjau)</h1>
      <p class="small muted">Daftar proposal aktif yang belum memperoleh keputusan akhir <code>ACCEPTED</code> atau <code>REJECTED</code>.</p>
      <?php if (empty($rows)): ?>
        <p class="muted mt-14">Seluruh proposal sudah mendapatkan respons final.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table mt-14">
            <thead>
              <tr>
                <th>Ref</th>
                <th>Event</th>
                <th><?= $role === 'EO' ? 'Company Tujuan' : ($role === 'COMPANY' ? 'Event Organizer' : 'Pihak Terlibat') ?></th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Terkirim</th>
                <th>Dibuka</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="mono">#<?= (int)$r['proposal_id'] ?></td>
                  <td><strong><?= e($r['event_name']) ?></strong></td>
                  <td><?= e($r['partner_name']) ?></td>
                  <td class="mono"><?= format_rupiah($r['requested_amount']) ?></td>
                  <td><?= e($r['status']) ?></td>
                  <td class="small"><?= format_date_id($r['sent_at']) ?></td>
                  <td class="small"><?= $r['opened_at'] ? format_date_id($r['opened_at']) : 'Belum' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>