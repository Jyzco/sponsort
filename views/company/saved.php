<?php
/**
 * Company Private Saved Events View (BR-05: private bookmarking without notifying EO)
 */
$uid = (int)$user['user_id'];

$savedEvents = db_fetch_all(
    'SELECT v.*, se.saved_at,
            GROUP_CONCAT(DISTINCT ec.name SEPARATOR ", ") AS cat_names
     FROM saved_event se
     JOIN v_event_discovery v ON v.event_id = se.event_id
     LEFT JOIN event_event_category eec ON eec.event_id = v.event_id
     LEFT JOIN event_category ec ON ec.category_id = eec.category_id
     WHERE se.company_id = ?
     GROUP BY v.event_id, se.saved_at
     ORDER BY se.saved_at DESC',
    'i',
    [$uid]
);
?>

<div class="page-head">
  <div>
    <h1>Event Tersimpan (Privat)</h1>
    <p class="muted small mb-0">Bookmark pribadi Anda. Event Organizer tidak menerima notifikasi saat Anda menyimpan Event.</p>
  </div>
  <a href="company.php?tab=discover" class="btn btn-primary btn-sm">Cari Event Lain</a>
</div>

<?php if (empty($savedEvents)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Event Tersimpan</h3>
    <p class="muted small mb-0">Gunakan ikon bintang pada direktori Event untuk menyimpan peluang menarik.</p>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($savedEvents as $ev): ?>
      <div class="card entity-card">
        <div class="space-between align-start gap-8">
          <span class="pill pill-info pill-xs"><?= e($ev['sponsorship_mode']) ?></span>
          <button type="button" class="btn-icon-pill" title="Hapus dari tersimpan"
                  onclick="toggleSaveAjax(this, 'toggle_save_event', 'event_id', <?= (int)$ev['event_id'] ?>, true)">
            &#9733;
          </button>
        </div>
        <h3 class="mt-8 mb-0"><?= e($ev['name']) ?></h3>
        <div class="small muted mt-4"><?= e($ev['eo_name']) ?> &middot; <?= e($ev['location']) ?></div>
        <div class="small muted mt-4"><?= format_date_id($ev['start_date']) ?> &middot; <?= format_rupiah($ev['funding_target']) ?></div>
        <p class="small muted mt-8"><?= e(mb_strimwidth($ev['description'], 0, 110, '...')) ?></p>
        <div class="small muted">Disimpan <?= format_date_id($ev['saved_at']) ?></div>
        <a href="company.php?tab=discover&event_id=<?= (int)$ev['event_id'] ?>" class="btn btn-primary btn-sm w-full mt-12">Lihat Detail &amp; I'm Interested</a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
