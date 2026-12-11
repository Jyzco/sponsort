/**
 * SponSort Client Interactivity (Vanilla JS)
 * - Quick demo login helper
 * - Private Save/Unsave AJAX toggle
 * - Discussion Room AJAX send & polling
 * - Registration preference minimum counters (>=3 & >=2)
 * - Reject reason note requirement toggle & Admin rejection modal
 */

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') || '' : '';
}

function showClientToast(message, type = 'info') {
  let stack = document.getElementById('flashToastStack');
  if (!stack) {
    stack = document.createElement('div');
    stack.id = 'flashToastStack';
    stack.className = 'toast-stack';
    document.body.appendChild(stack);
  }
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.innerHTML = `<span></span><button type="button" class="toast-close" aria-label="Tutup">&times;</button>`;
  el.querySelector('span').textContent = message;
  el.querySelector('button').onclick = () => el.remove();
  stack.appendChild(el);
  setTimeout(() => el.remove(), 4200);
}

function toggleSidebar() {
  const sb = document.getElementById('appSidebar');
  if (sb) sb.classList.toggle('open');
}

function openAppModal(title, html) {
  const modal = document.getElementById('appModal');
  if (!modal) return;
  document.getElementById('appModalTitle').textContent = title;
  document.getElementById('appModalBody').innerHTML = html;
  modal.classList.remove('hidden');
}

function closeAppModal() {
  const modal = document.getElementById('appModal');
  if (modal) modal.classList.add('hidden');
}

function demoLogin(email, password) {
  const emailEl = document.getElementById('loginEmail');
  const passEl = document.getElementById('loginPassword');
  const form = document.getElementById('loginForm');
  if (!emailEl || !passEl || !form) return;
  emailEl.value = email;
  passEl.value = password;
  form.submit();
}

async function toggleSaveAjax(btn, actionName, idField, targetId, reloadOnUnsave = false) {
  const fd = new FormData();
  fd.append('action', actionName);
  fd.append(idField, String(targetId));
  fd.append('csrf_token', getCsrfToken());

  btn.disabled = true;
  try {
    const res = await fetch('api/action.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Gagal menyimpan.');
    }
    if (reloadOnUnsave && !data.saved) {
      window.location.reload();
      return;
    }
    if (btn.classList.contains('btn-icon-pill')) {
      btn.innerHTML = data.saved ? '&#9733;' : '&#9734;';
    } else {
      btn.innerHTML = data.saved
        ? (idField === 'event_id' ? '&#9733; Event Tersimpan (Privat)' : '&#9733; Tersimpan (Privat)')
        : (idField === 'event_id' ? '&#9734; Simpan Event' : '&#9734; Simpan Company');
    }
    showClientToast(data.message, 'success');
  } catch (err) {
    showClientToast(err.message, 'danger');
  } finally {
    btn.disabled = false;
  }
}

function appendChatBubble(msg) {
  const box = document.getElementById('chatMessagesBox');
  if (!box) return;
  if (box.querySelector(`[data-msg-id="${msg.message_id}"]`)) return;

  const row = document.createElement('div');
  row.className = `chat-bubble-row ${msg.is_me ? 'me' : 'them'}`;
  row.setAttribute('data-msg-id', String(msg.message_id));

  const bubble = document.createElement('div');
  bubble.className = 'chat-bubble';

  const meta = document.createElement('div');
  meta.className = 'chat-meta';
  const strong = document.createElement('strong');
  strong.textContent = msg.sender_name;
  const timeSpan = document.createElement('span');
  timeSpan.textContent = msg.sent_at;
  meta.appendChild(strong);
  meta.appendChild(timeSpan);

  const text = document.createElement('div');
  text.className = 'chat-text';
  text.textContent = msg.body;

  bubble.appendChild(meta);
  bubble.appendChild(text);
  row.appendChild(bubble);
  box.appendChild(row);
  box.setAttribute('data-last-id', String(msg.message_id));
  box.scrollTop = box.scrollHeight;
}

async function submitChatAjax(e) {
  e.preventDefault();
  const form = e.target;
  const input = document.getElementById('chatInput');
  const convId = form.querySelector('input[name="conversation_id"]').value;
  const body = input.value.trim();
  if (!body) return false;

  const fd = new FormData();
  fd.append('action', 'send_message');
  fd.append('conversation_id', convId);
  fd.append('body', body);
  fd.append('csrf_token', getCsrfToken());

  const btn = form.querySelector('button[type="submit"]');
  btn.disabled = true;
  try {
    const res = await fetch('api/action.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Gagal mengirim pesan.');
    }
    input.value = '';
    appendChatBubble(data.message);
  } catch (err) {
    showClientToast(err.message, 'danger');
  } finally {
    btn.disabled = false;
  }
  return false;
}

function toggleRejectNoteReq(selectEl) {
  const opt = selectEl.options[selectEl.selectedIndex];
  const req = opt && opt.getAttribute('data-requires-note') === '1';
  const form = selectEl.closest('form');
  if (!form) return;
  const textarea = form.querySelector('textarea[name="response_note"]');
  const hint = form.querySelector('.reject-note-req');
  if (textarea) textarea.required = req;
  if (hint) {
    hint.textContent = req ? '(WAJIB diisi untuk alasan Other)' : '(opsional)';
    hint.style.color = req ? '#B91C1C' : '';
  }
}

function validateRejectForm(form) {
  const select = form.querySelector('select[name="response_reason_id"]');
  const opt = select && select.options[select.selectedIndex];
  const req = opt && opt.getAttribute('data-requires-note') === '1';
  const note = form.querySelector('textarea[name="response_note"]');
  if (req && (!note || !note.value.trim())) {
    showClientToast('Alasan "Other" wajib menyertakan catatan penjelasan.', 'danger');
    return false;
  }
  return true;
}

function openRejectUserModal(userId, orgName) {
  const csrf = getCsrfToken();
  const safeName = orgName.replace(/</g, '&lt;').replace(/>/g, '&gt;');
  openAppModal(`Tolak Verifikasi: ${safeName}`, `
    <form method="post" action="admin.php?tab=verifications" class="stack">
      <input type="hidden" name="csrf_token" value="${csrf}" />
      <input type="hidden" name="action" value="verify_account" />
      <input type="hidden" name="user_id" value="${userId}" />
      <input type="hidden" name="decision" value="REJECTED" />
      <div class="field">
        <label>Alasan Penolakan (Wajib) *</label>
        <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Data profil/legalitas organisasi belum lengkap..."></textarea>
      </div>
      <div class="row gap-8 justify-end">
        <button type="button" class="btn btn-outline btn-sm" onclick="closeAppModal()">Batal</button>
        <button type="submit" class="btn btn-danger-outline btn-sm">Konfirmasi Penolakan</button>
      </div>
    </form>
  `);
}

document.addEventListener('DOMContentLoaded', () => {
  // Auto-hide flash toasts
  const stack = document.getElementById('flashToastStack');
  if (stack) {
    setTimeout(() => {
      stack.querySelectorAll('.toast').forEach(t => t.remove());
    }, 5500);
  }

  // Preference counter for register step 3 & profile preferences
  const prefForm = document.getElementById('prefForm');
  if (prefForm) {
    const updateCounts = () => {
      const a = prefForm.querySelectorAll('input[data-group="prefA"]:checked').length;
      const b = prefForm.querySelectorAll('input[data-group="prefB"]:checked').length;
      const ca = document.getElementById('countPrefA');
      const cb = document.getElementById('countPrefB');
      if (ca) {
        ca.textContent = `${a} / 3 min`;
        ca.style.color = a >= 3 ? '#15803D' : '#B45309';
      }
      if (cb) {
        cb.textContent = `${b} / 2 min`;
        cb.style.color = b >= 2 ? '#15803D' : '#B45309';
      }
    };
    prefForm.addEventListener('change', updateCounts);
    updateCounts();
  }

  // Scroll chat to bottom & poll new encrypted messages every 5 seconds
  const chatBox = document.getElementById('chatMessagesBox');
  if (chatBox) {
    chatBox.scrollTop = chatBox.scrollHeight;
    const convId = chatBox.getAttribute('data-conv-id');
    setInterval(async () => {
      try {
        const lastId = chatBox.getAttribute('data-last-id') || '0';
        const res = await fetch(`api/action.php?action=fetch_messages&conversation_id=${convId}&after_id=${lastId}`);
        if (!res.ok) return;
        const data = await res.json();
        if (data.ok && Array.isArray(data.messages)) {
          data.messages.forEach(appendChatBubble);
        }
      } catch (_) {}
    }, 5000);
  }
});
