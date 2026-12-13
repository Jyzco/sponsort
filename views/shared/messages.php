<?php
// View bersama Discussion Room: daftar percakapan dan chat terenkripsi EO-Company.

/** @var array $user Pengguna yang sedang login, disiapkan oleh controller (eo.php / company.php) */
$uid = (int)$user['user_id'];
$role = $user['role'];
$baseUrl = role_workspace_url($role);

$whereParty = $role === 'COMPANY' ? 'c.company_id = ?' : 'e.eo_id = ?';
$conversations = db_fetch_all(
  "SELECT c.*, e.name AS event_name, e.location AS event_location, e.start_date, e.eo_id,
            eo.name AS eo_name, eo.avatar_color AS eo_color, eo.logo_ref AS eo_logo,
            cmp.name AS company_name, cmp.avatar_color AS cmp_color, cmp.logo_ref AS cmp_logo,
            p.status AS proposal_status,
            (SELECT COUNT(*) FROM message m WHERE m.conversation_id = c.conversation_id) AS msg_count
     FROM conversation c
     JOIN event e ON e.event_id = c.event_id
     JOIN event_organizer eo ON eo.user_id = e.eo_id
     JOIN company cmp ON cmp.user_id = c.company_id
     LEFT JOIN proposal p ON p.proposal_id = c.proposal_id
     WHERE $whereParty
     ORDER BY FIELD(c.state, 'OPEN', 'CLOSED'), c.created_at DESC",
  'i',
  [$uid]
);

$activeConvId = (int)($_GET['conv'] ?? 0);
if ($activeConvId === 0 && !empty($conversations)) {
  $activeConvId = (int)$conversations[0]['conversation_id'];
}

$activeConv = null;
foreach ($conversations as $cv) {
  if ((int)$cv['conversation_id'] === $activeConvId) {
    $activeConv = $cv;
    break;
  }
}

$messages = [];
if ($activeConv) {
  $rawMsgs = db_fetch_all(
    'SELECT message_id, sender_id, body, sent_at
         FROM message
         WHERE conversation_id = ?
         ORDER BY sent_at ASC, message_id ASC',
    'i',
    [(int)$activeConv['conversation_id']]
  );
  foreach ($rawMsgs as $rm) {
    $sid = (int)$rm['sender_id'];
    $messages[] = [
      'message_id' => (int)$rm['message_id'],
      'sender_id' => $sid,
      'sender_name' => $sid === (int)$activeConv['company_id'] ? $activeConv['company_name'] : $activeConv['eo_name'],
      'is_me' => $sid === $uid,
      'body' => decrypt_chat_body($rm['body'], (int)$activeConv['conversation_id']),
      'sent_at' => format_date_id($rm['sent_at'], true),
    ];
  }
}
?>

<div class="page-head">
  <div>
    <h1>Diskusi</h1>
    <p>Satu percakapan untuk setiap Event atau proposal. Pesan terenkripsi dan hanya bisa dibaca kedua pihak.</p>
  </div>
</div>

<?php if (empty($conversations)): ?>
  <div class="card empty-state">
    <span class="empty-icon"><?= icon('message', 86) ?></span>
    <h2>Belum ada diskusi</h2>
    <p><?= $role === 'COMPANY'
          ? 'Tekan I\'m Interested di halaman Event, atau buka proposal masuk, untuk memulai percakapan.'
          : 'Diskusi dimulai saat Company menekan I\'m Interested atau menerima proposal kamu.' ?></p>
    <a href="<?= e($baseUrl) ?>?tab=discover" class="btn btn-primary btn-empty"><?= $role === 'COMPANY' ? 'Cari Event' : 'Cari Company' ?></a>
  </div>
<?php else: ?>
  <div class="chat-layout<?= isset($_GET['conv']) ? ' has-active' : '' ?>">
    <nav class="card chat-list-card" aria-label="Daftar percakapan">
      <?php foreach ($conversations as $cv):
        $partnerName = $role === 'COMPANY' ? $cv['eo_name'] : $cv['company_name'];
        $partnerLogo = $role === 'COMPANY' ? $cv['eo_logo'] : $cv['cmp_logo'];
        $isSelected = $activeConv && (int)$cv['conversation_id'] === (int)$activeConv['conversation_id'];
        $closed = $cv['state'] !== 'OPEN';
      ?>
        <a href="<?= e($baseUrl) ?>?tab=messages&amp;conv=<?= (int)$cv['conversation_id'] ?>" class="chat-thread-item" <?= $isSelected ? ' aria-current="page"' : '' ?>>
          <span class="<?= $closed ? 'is-closed' : '' ?>"><?= entity_avatar($partnerName, $partnerLogo) ?></span>
          <div class="list-row-main">
            <b class="truncate" style="display:block"><?= e($partnerName) ?></b>
            <span class="truncate" style="display:block"><?= e($cv['event_name']) ?></span>
          </div>
          <span class="small muted" style="flex:none"><?= $closed ? 'Ditutup' : (int)$cv['msg_count'] . ' pesan' ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <section class="card chat-room-card" aria-label="Ruang chat">
      <?php if ($activeConv):
        $partnerName = $role === 'COMPANY' ? $activeConv['eo_name'] : $activeConv['company_name'];
        $partnerLogo = $role === 'COMPANY' ? $activeConv['eo_logo'] : $activeConv['cmp_logo'];
      ?>
        <div class="chat-room-head">
          <div class="row gap-12" style="min-width:0">
            <a href="<?= e($baseUrl) ?>?tab=messages" class="btn-icon chat-back" aria-label="Kembali ke daftar percakapan"><?= icon('arrow-left', 20) ?></a>
            <?= entity_avatar($partnerName, $partnerLogo) ?>
            <div class="list-row-main">
              <h2 class="mb-0" style="font-size:20px"><?= e($partnerName) ?></h2>
              <span><?= e($activeConv['event_name']) ?> · <?= e($activeConv['event_location']) ?> · <?= e(format_date_id($activeConv['start_date'])) ?></span>
            </div>
          </div>
          <div class="row gap-8">
            <?php if (!empty($activeConv['proposal_status'])): ?><?= status_badge($activeConv['proposal_status']) ?><?php endif; ?>
            <?php if (!empty($activeConv['proposal_id'])): ?>
              <a href="<?= e($baseUrl) ?>?tab=proposals&amp;id=<?= (int)$activeConv['proposal_id'] ?>" class="btn btn-light btn-sm">Lihat Proposal</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="chat-lock"><?= icon('lock', 16) ?>Pesan terenkripsi. Admin tidak bisa membaca isi percakapan.</div>

        <div class="chat-messages" id="chatMessagesBox" aria-live="polite"
          data-conv-id="<?= (int)$activeConv['conversation_id'] ?>"
          data-last-id="<?= !empty($messages) ? (int)end($messages)['message_id'] : 0 ?>">
          <?php if (empty($messages)): ?>
            <div class="empty-state" style="margin:auto">
              <span class="empty-icon"><?= icon('message', 74) ?></span>
              <h3>Belum ada pesan</h3>
              <p>Mulai dengan perkenalan singkat dan tujuan kamu.</p>
            </div>
          <?php else: ?>
            <?php foreach ($messages as $m): ?>
              <div class="chat-bubble-row <?= $m['is_me'] ? 'me' : 'them' ?>" data-msg-id="<?= (int)$m['message_id'] ?>">
                <div class="chat-bubble">
                  <div class="chat-meta"><strong><?= e($m['sender_name']) ?></strong><span><?= e($m['sent_at']) ?></span></div>
                  <div class="chat-text"><?= e($m['body']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <?php if ($activeConv['state'] === 'OPEN'): ?>
          <?php if (is_verified_user($user)): ?>
            <form class="chat-compose" id="chatSendForm" onsubmit="return submitChatAjax(event)">
              <input type="hidden" name="conversation_id" value="<?= (int)$activeConv['conversation_id'] ?>" />
              <label for="chatInput" class="sr-only">Tulis pesan</label>
              <textarea name="body" id="chatInput" rows="2" required maxlength="4000" placeholder="Tulis pesan" aria-describedby="chatError"></textarea>
              <button type="submit" class="btn btn-primary" aria-label="Kirim pesan" data-loading-text="Mengirim..."><?= icon('send', 20) ?><span class="hide-sm">Kirim</span></button>
            </form>
            <div class="field-error chat-error" id="chatError" role="alert" hidden></div>
          <?php else: ?>
            <div class="chat-lock">Akun yang belum diverifikasi belum bisa mengirim pesan.</div>
          <?php endif; ?>
        <?php else: ?>
          <div class="chat-closed">
            <p class="mb-0"><b>Diskusi ditutup</b> · proposal ditolak <?= e(format_date_id($activeConv['closed_at'], true)) ?>.</p>
            <?php if ($role === 'COMPANY'): ?>
              <a href="company.php?tab=discover&amp;event_id=<?= (int)$activeConv['event_id'] ?>" class="btn btn-primary w-full">I'm Interested</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
<?php endif; ?>