<?php
/**
 * Company Private Saved Events View (BR-05: private bookmarking without notifying EO)
 */
/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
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
    <h1>Event tersimpan</h1>
    <p>Hanya kamu yang bisa melihat daftar ini. EO tidak diberi tahu saat kamu menyimpannya.</p>
  </div>
  <a href="company.php?tab=discover" class="btn btn-light"><?= icon('search', 20) ?>Cari Event</a>
</div>

<?php if (empty($savedEvents)): ?>
  <div class="card empty-state">
    <span class="empty-icon"><?= icon('bookmark', 86) ?></span>
    <h2>Belum ada Event tersimpan</h2>
    <p>Tekan ikon simpan di hasil pencarian supaya Event mudah dibuka lagi.</p>
    <a href="company.php?tab=discover" class="btn btn-primary btn-empty">Cari Event</a>
  </div>
<?php else: ?>
  <div class="result-list">
    <?php foreach ($savedEvents as $ev): ?>
      <article class="result-row is-event">
        <div class="result-who">
          <?= date_stack($ev['start_date']) ?>
          <?= event_thumb('lg', $ev) ?>
          <div class="list-row-main">
            <h3><a href="company.php?tab=discover&amp;event_id=<?= (int)$ev['event_id'] ?>" style="color:inherit"><?= e($ev['name']) ?></a></h3>
            <p><?= e($ev['eo_name']) ?> · <?= e($ev['location']) ?></p>
          </div>
        </div>
        <div class="result-meta"><b><?= format_rupiah($ev['funding_target']) ?></b><?= number_format((int)$ev['estimated_attendees'], 0, ',', '.') ?> peserta</div>
        <div class="result-meta"><b>Disimpan</b><?= e(format_date_id($ev['saved_at'])) ?></div>
        <div class="result-actions">
          <button type="button" class="btn-icon-pill" aria-pressed="true" aria-label="Hapus <?= e($ev['name']) ?> dari tersimpan"
                  onclick="toggleSaveAjax(this, 'toggle_save_event', 'event_id', <?= (int)$ev['event_id'] ?>, true)"><?= icon('bookmark', 20) ?></button>
          <a href="company.php?tab=discover&amp;event_id=<?= (int)$ev['event_id'] ?>" class="btn btn-primary btn-sm">Lihat Event</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
