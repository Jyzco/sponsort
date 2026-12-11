<?php
/**
 * Admin Data Management Monitor (Showcases all 24 Physical Design Tables & 6 SQL Views)
 */
$tableGroups = [
    'Akun & Profil (Super/Subtype — 3 Tabel)' => ['user_account', 'event_organizer', 'company'],
    'Preferensi (Junction N:M — 4 Tabel)' => ['company_interest', 'company_objective', 'eo_event_category', 'eo_target_audience'],
    'Event & Relasi (3 Tabel)' => ['event', 'event_event_category', 'event_target_audience'],
    'Interaksi & Workflow (7 Tabel)' => ['saved_event', 'saved_company', 'proposal', 'conversation', 'message', 'partner_display_approval', 'notification'],
    'Referensi Lookup (7 Tabel)' => ['industry', 'organization_type', 'sponsorship_interest', 'sponsorship_objective', 'event_category', 'target_audience', 'response_reason'],
];

$viewNames = [
    'v_event_discovery' => 'Discovery & Detail Event (PIC terlindungi oleh show_contact)',
    'v_company_discovery' => 'Discovery & Profil Company (PIC terlindungi oleh show_contact)',
    'v_eo_public_profile' => 'Profil Publik Event Organizer',
    'v_company_partner_kami' => 'Logo Partner Kami (hanya proposal ACCEPTED + approval APPROVED)',
    'v_proposal_summary' => 'Agregasi Ringkasan Status Proposal untuk Dashboard',
    'v_reminder_candidates' => 'Kandidat Pengingat IN_REVIEW > 30 Hari',
];

$totalTablesCount = 0;
foreach ($tableGroups as $grpTables) {
    $totalTablesCount += count($grpTables);
}
?>

<div class="page-head">
  <div>
    <h1>Data Management Monitor (Physical Design)</h1>
    <p class="muted small mb-0">Implementasi lengkap rancangan basis data relasional SponSort: <strong><?= $totalTablesCount ?> Tabel Base Relations</strong> &amp; <strong><?= count($viewNames) ?> SQL Views</strong> di MariaDB/MySQLi.</p>
  </div>
</div>

<div class="grid-2 mb-24">
  <?php foreach ($tableGroups as $groupLabel => $tables): ?>
    <div class="card">
      <h3><?= e($groupLabel) ?></h3>
      <div class="table-wrap mt-8">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Relasi (Tabel)</th>
              <th class="text-right">Jumlah Baris Live</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tables as $t):
              $cntRow = db_fetch_one("SELECT COUNT(*) AS cnt FROM `$t`");
            ?>
              <tr>
                <td class="mono small"><strong><?= e($t) ?></strong></td>
                <td class="text-right mono"><?= (int)($cntRow['cnt'] ?? 0) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h3>6 SQL Views Aktif (Physical Design §5.5)</h3>
  <div class="table-wrap mt-8">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama View</th>
          <th>Fungsi Bisnis &amp; Keamanan</th>
          <th class="text-right">Baris Terlihat</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($viewNames as $vName => $vDesc):
          $vCnt = db_fetch_one("SELECT COUNT(*) AS cnt FROM `$vName`");
        ?>
          <tr>
            <td class="mono small"><strong><?= e($vName) ?></strong></td>
            <td class="small muted"><?= e($vDesc) ?></td>
            <td class="text-right mono"><?= (int)($vCnt['cnt'] ?? 0) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
