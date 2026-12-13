<?php
// View persetujuan EO atas permintaan tampilnya logo di bagian Partner Kami.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];

$approvals = db_fetch_all(
  'SELECT a.*, p.event_id, p.company_id, p.responded_at,
            e.name AS event_name, cmp.name AS company_name, cmp.location AS company_location, cmp.logo_ref AS company_logo
     FROM partner_display_approval a
     JOIN proposal p ON p.proposal_id = a.proposal_id
     JOIN event e ON e.event_id = p.event_id
     JOIN company cmp ON cmp.user_id = p.company_id
     WHERE e.eo_id = ?
     ORDER BY FIELD(a.status, "PENDING", "APPROVED", "DECLINED"), a.requested_at DESC',
  'i',
  [$uid]
);
?>
<?php
$pending = array_values(array_filter($approvals, fn($a) => $a['status'] === 'PENDING'));
$answered = array_values(array_filter($approvals, fn($a) => $a['status'] !== 'PENDING'));
?>

<div class="page-head">
  <div>
    <h1>Partner Kami</h1>
    <p>Company yang menerima proposal kamu meminta izin menampilkan nama dan logo kamu di bagian Partner Kami profil mereka.</p>
  </div>
</div>

<?php if (empty($approvals)): ?>
  <div class="card empty-state">
    <span class="empty-icon"><?= icon('award', 86) ?></span>
    <h2>Belum ada permintaan</h2>
    <p>Permintaan muncul otomatis saat proposal kamu diterima Company.</p>
    <a href="eo.php?tab=proposals" class="btn btn-primary btn-empty">Lihat Proposal</a>
  </div>
<?php else: ?>

  <div class="layout-aside">
    <section class="stack" style="gap:20px" aria-labelledby="judulMenunggu">
      <h2 id="judulMenunggu" class="sr-only">Menunggu jawaban</h2>
      <?php if (empty($pending)): ?>
        <div class="card empty-state">
          <span class="empty-icon"><?= icon('check', 86) ?></span>
          <h3>Semua permintaan sudah dijawab</h3>
          <p>Permintaan baru muncul saat ada proposal yang diterima.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($pending as $ap): ?>
        <article class="card">
          <div class="list-row" style="padding:0 0 16px;border:0">
            <?= entity_avatar($ap['company_name'], $ap['company_logo'] ?? null, 'md') ?>
            <div class="list-row-main">
              <h3 class="mb-0" style="font-size:22px">Izin tampil di <?= e($ap['company_name']) ?></h3>
              <span><?= e($ap['event_name']) ?> · diminta <?= e(format_date_id($ap['requested_at'])) ?></span>
            </div>
          </div>
          <p class="muted">Nama dan logo <?= e($user['name']) ?> akan tampil di profil <?= e($ap['company_name']) ?> sebagai partner Event ini. Kamu bisa menolak tanpa memengaruhi status proposal.</p>
          <div class="decide-row">
            <form method="post" action="eo.php?tab=partner_approvals">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="decide_partner_logo" />
              <input type="hidden" name="proposal_id" value="<?= (int)$ap['proposal_id'] ?>" />
              <input type="hidden" name="decision" value="DECLINED" />
              <button type="submit" class="btn btn-reject w-full">Tolak</button>
            </form>
            <form method="post" action="eo.php?tab=partner_approvals">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="decide_partner_logo" />
              <input type="hidden" name="proposal_id" value="<?= (int)$ap['proposal_id'] ?>" />
              <input type="hidden" name="decision" value="APPROVED" />
              <button type="submit" class="btn btn-primary w-full">Setujui</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <aside class="focus-card" aria-labelledby="judulPratinjau">
      <h2 id="judulPratinjau">Pratinjau</h2>
      <p>Begini tampilan kamu di bagian Partner Kami profil Company.</p>
      <div class="card" style="color:var(--app-ink)">
        <h3 style="font-size:18px">Partner Kami</h3>
        <div class="partner-tile">
          <?= entity_avatar($user['name'], $user['profile']['logo_ref'] ?? null) ?>
          <div class="list-row-main"><b><?= e($user['name']) ?></b><span><?= e($pending[0]['event_name'] ?? ($answered[0]['event_name'] ?? 'Nama Event')) ?></span></div>
        </div>
      </div>
      <?php if (empty($user['profile']['logo_ref'])): ?>
        <p>Belum ada logo yang diunggah. Tanpa logo, Company menampilkan inisial atau foto profil bawaan.</p>
        <a href="eo.php?tab=profile" class="btn btn-on-blue w-full"><?= icon('upload', 20) ?>Unggah Logo</a>
      <?php endif; ?>
    </aside>
  </div>

  <?php if ($answered): ?>
    <section class="card" aria-labelledby="judulDijawab">
      <h2 id="judulDijawab">Sudah dijawab</h2>
      <div class="list-rows">
        <?php foreach ($answered as $ap): ?>
          <div class="list-row">
            <?= entity_avatar($ap['company_name'], $ap['company_logo'] ?? null) ?>
            <div class="list-row-main"><b><?= e($ap['company_name']) ?></b><span><?= e($ap['event_name']) ?><?= $ap['decided_at'] ? ' · ' . e(format_date_id($ap['decided_at'])) : '' ?></span></div>
            <?= $ap['status'] === 'APPROVED' ? status_badge('APPROVED') : '<span class="badge badge-rejected"><span class="badge-dot" aria-hidden="true"></span>Ditolak</span>' ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>