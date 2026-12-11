<?php
/**
 * Shared Discussion / Negotiation Room View (EO & Company)
 * Messages are stored AES-256-GCM encrypted in DB and decrypted only for authorized participants.
 */
$uid = (int)$user['user_id'];
$role = $user['role'];
$baseUrl = role_workspace_url($role);

$whereParty = $role === 'COMPANY' ? 'c.company_id = ?' : 'e.eo_id = ?';
$conversations = db_fetch_all(
    "SELECT c.*, e.name AS event_name, e.location AS event_location, e.start_date, e.eo_id,
            eo.name AS eo_name, eo.avatar_color AS eo_color,
            cmp.name AS company_name, cmp.avatar_color AS cmp_color,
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
    <h1>Discussion Room (Terenkripsi E2EE)</h1>
    <p class="muted small mb-0">
      Komunikasi kontekstual per Event/Proposal. Isi pesan dienkripsi AES-256-GCM; Admin tidak dapat membaca isi percakapan Anda.
    </p>
  </div>
</div>

<?php if (empty($conversations)): ?>
  <div class="card empty-state">
    <h3>Belum Ada Ruang Diskusi</h3>
    <p class="muted small">
      <?= $role === 'COMPANY'
        ? 'Klik "I\'m Interested" pada Event atau buka Proposal masuk untuk memulai percakapan.'
        : 'Kirim proposal ke Perusahaan atau tunggu Perusahaan menekan "I\'m Interested" pada Event Anda.' ?>
    </p>
    <a href="<?= e($baseUrl) ?>?tab=discover" class="btn btn-primary btn-sm">Jelajahi <?= $role === 'COMPANY' ? 'Event' : 'Company' ?></a>
  </div>
<?php else: ?>
  <div class="chat-layout">
    <div class="card chat-list-card">
      <div class="strong small muted mb-12">DAFTAR PERCAKAPAN (<?= count($conversations) ?>)</div>
      <div class="stack gap-8">
        <?php foreach ($conversations as $cv):
          $partnerName = $role === 'COMPANY' ? $cv['eo_name'] : $cv['company_name'];
          $isSelected = $activeConv && (int)$cv['conversation_id'] === (int)$activeConv['conversation_id'];
        ?>
          <a href="<?= e($baseUrl) ?>?tab=messages&conv=<?= (int)$cv['conversation_id'] ?>"
             class="chat-thread-item <?= $isSelected ? 'active' : '' ?>">
            <div class="space-between gap-8">
              <strong class="truncate"><?= e($partnerName) ?></strong>
              <span class="pill <?= $cv['state'] === 'OPEN' ? 'pill-accepted' : 'pill-rejected' ?> pill-xs">
                <?= e($cv['state']) ?>
              </span>
            </div>
            <div class="small muted truncate mt-4"><?= e($cv['event_name']) ?></div>
            <div class="space-between small muted mt-4">
              <span class="mono"><?= e($cv['source']) ?><?= $cv['proposal_status'] ? ' · ' . e($cv['proposal_status']) : '' ?></span>
              <span><?= (int)$cv['msg_count'] ?> pesan</span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card chat-room-card">
      <?php if ($activeConv):
        $partnerName = $role === 'COMPANY' ? $activeConv['eo_name'] : $activeConv['company_name'];
      ?>
        <div class="chat-room-head">
          <div>
            <div class="row gap-8 align-center">
              <h3 class="mb-0"><?= e($partnerName) ?></h3>
              <span class="pill <?= $activeConv['state'] === 'OPEN' ? 'pill-accepted' : 'pill-rejected' ?> pill-xs">
                <?= e($activeConv['state']) ?>
              </span>
              <span class="pill pill-info pill-xs"><?= e($activeConv['source']) ?></span>
            </div>
            <div class="small muted mt-4">
              Konteks Event: <strong><?= e($activeConv['event_name']) ?></strong> (<?= e($activeConv['event_location']) ?> &middot; <?= format_date_id($activeConv['start_date']) ?>)
            </div>
          </div>
          <div class="row gap-8">
            <span class="pill pill-sdg pill-xs">AES-256-GCM</span>
            <?php if (!empty($activeConv['proposal_id'])): ?>
              <a href="<?= e($baseUrl) ?>?tab=proposals&id=<?= (int)$activeConv['proposal_id'] ?>" class="btn btn-outline btn-sm">Lihat Proposal</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="chat-messages" id="chatMessagesBox"
             data-conv-id="<?= (int)$activeConv['conversation_id'] ?>"
             data-last-id="<?= !empty($messages) ? (int)end($messages)['message_id'] : 0 ?>">
          <?php if (empty($messages)): ?>
            <div class="muted small text-center" style="padding:24px">Belum ada pesan. Mulai diskusi di bawah ini.</div>
          <?php else: ?>
            <?php foreach ($messages as $m): ?>
              <div class="chat-bubble-row <?= $m['is_me'] ? 'me' : 'them' ?>" data-msg-id="<?= (int)$m['message_id'] ?>">
                <div class="chat-bubble">
                  <div class="chat-meta">
                    <strong><?= e($m['sender_name']) ?></strong>
                    <span><?= e($m['sent_at']) ?></span>
                  </div>
                  <div class="chat-text"><?= nl2br(e($m['body'])) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <?php if ($activeConv['state'] === 'OPEN'): ?>
          <?php if (is_verified_user($user)): ?>
            <form class="chat-compose" id="chatSendForm" onsubmit="return submitChatAjax(event)">
              <input type="hidden" name="conversation_id" value="<?= (int)$activeConv['conversation_id'] ?>" />
              <textarea name="body" id="chatInput" rows="2" required maxlength="4000" placeholder="Tulis pesan negosiasi atau klarifikasi sponsorship..."></textarea>
              <button type="submit" class="btn btn-primary">Kirim</button>
            </form>
          <?php else: ?>
            <div class="alert-banner alert-warn mb-0">Akun berstatus <?= e($user['verification_status']) ?> tidak dapat mengirim pesan sebelum diverifikasi Admin.</div>
          <?php endif; ?>
        <?php else: ?>
          <div class="alert-banner alert-danger mb-0">
            <strong>Ruang Diskusi Ditutup (CLOSED)</strong> — Proposal ditolak pada <?= format_date_id($activeConv['closed_at'], true) ?>.
            <?= $role === 'COMPANY' ? 'Untuk membuka kembali diskusi Event ini, gunakan tombol "I\'m Interested" pada halaman detail Event.' : '' ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
