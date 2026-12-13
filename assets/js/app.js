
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

let appModalTrigger = null;

function openAppModal(title, html) {
  const modal = document.getElementById('appModal');
  if (!modal) return;
  appModalTrigger = document.activeElement;
  document.getElementById('appModalTitle').textContent = title;
  document.getElementById('appModalBody').innerHTML = html;
  if (!modal.open) modal.showModal();
}

function closeAppModal() {
  const modal = document.getElementById('appModal');
  if (modal && modal.open) modal.close();
}

/* Dialog yang sudah ada di halaman: <button data-open-dialog="idDialog"> */
function openDialog(id, trigger) {
  const d = document.getElementById(id);
  if (!d) return;
  d._trigger = trigger || document.activeElement;
  d.showModal();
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
    btn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
    const label = btn.querySelector('[data-save-label]');
    if (label) {
      label.textContent = data.saved ? 'Tersimpan' : 'Simpan';
    }
    if (btn.hasAttribute('aria-label')) {
      btn.setAttribute('aria-label', data.saved ? 'Hapus dari tersimpan' : 'Simpan');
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
    hint.textContent = req ? '(wajib untuk alasan ini)' : '(opsional)';
    hint.classList.toggle('text-danger', req);
  }
}

function validateRejectForm(form) {
  const select = form.querySelector('select[name="response_reason_id"]');
  const opt = select && select.options[select.selectedIndex];
  const req = opt && opt.getAttribute('data-requires-note') === '1';
  const note = form.querySelector('textarea[name="response_note"]');
  if (req && (!note || !note.value.trim())) {
    showClientToast('Alasan ini wajib disertai catatan.', 'danger');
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
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="closeAppModal()">Batal</button>
        <button type="submit" class="btn btn-danger">Tolak Verifikasi</button>
      </div>
    </form>
  `);
}

document.addEventListener('DOMContentLoaded', () => {
  // Semua <dialog>: fokus kembali ke pemicu, klik latar menutup
  document.querySelectorAll('dialog').forEach((d) => {
    d.addEventListener('close', () => {
      const t = d._trigger || (d.id === 'appModal' ? appModalTrigger : null);
      if (t && typeof t.focus === 'function') t.focus();
    });
    d.addEventListener('click', (ev) => { if (ev.target === d) d.close(); });
  });
  document.querySelectorAll('[data-open-dialog]').forEach((b) => {
    b.addEventListener('click', () => openDialog(b.getAttribute('data-open-dialog'), b));
  });
  document.querySelectorAll('[data-close-dialog]').forEach((b) => {
    b.addEventListener('click', () => { const d = b.closest('dialog'); if (d) d.close(); });
  });

  // Menu akun: tutup saat klik di luar atau Escape
  const account = document.querySelector('details.account');
  if (account) {
    document.addEventListener('click', (ev) => { if (account.open && !account.contains(ev.target)) account.open = false; });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && account.open) { account.open = false; account.querySelector('summary').focus(); }
    });
  }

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
        ca.className = a >= 3 ? 'pill pill-accepted pill-xs' : 'pill pill-review pill-xs';
      }
      if (cb) {
        cb.textContent = `${b} / 2 min`;
        cb.className = b >= 2 ? 'pill pill-accepted pill-xs' : 'pill pill-review pill-xs';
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

/* Foto Event opsional di form Buat/Edit Event (E03): pilih, seret, pratinjau, ganti, hapus */
function initCoverUpload(field) {
  const input = field.querySelector('[data-cover-input]');
  const drop = field.querySelector('[data-cover-drop]');
  const preview = field.querySelector('[data-cover-preview]');
  const empty = field.querySelector('[data-cover-empty]');
  const pick = field.querySelector('[data-cover-pick]');
  const pickText = field.querySelector('[data-cover-pick-text]');
  const removeBtn = field.querySelector('[data-cover-remove]');
  const removeFlag = field.querySelector('[data-cover-remove-flag]');
  const errorBox = field.querySelector('[data-cover-error]');
  const maxBytes = Number(field.getAttribute('data-max-bytes')) || 5 * 1024 * 1024;
  const allowed = ['image/jpeg', 'image/png', 'image/webp'];
  let objectUrl = null;

  const showError = (msg) => {
    errorBox.textContent = msg;
    errorBox.hidden = !msg;
    drop.classList.toggle('has-error', Boolean(msg));
  };
  const setImage = (src) => {
    if (objectUrl && src !== objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
    preview.hidden = !src;
    empty.hidden = Boolean(src);
    if (src) preview.src = src; else preview.removeAttribute('src');
    drop.classList.toggle('has-image', Boolean(src));
    removeBtn.hidden = !src;
    pickText.textContent = src ? 'Ganti Foto' : 'Pilih Foto';
  };
  const useFile = (file) => {
    if (!file) return;
    if (!allowed.includes(file.type)) {
      input.value = '';
      showError('Format foto tidak didukung. Pilih JPG, PNG, atau WEBP.');
      return;
    }
    if (file.size > maxBytes) {
      input.value = '';
      showError('Foto terlalu besar. Pilih foto maksimal 5 MB.');
      return;
    }
    showError('');
    removeFlag.value = '0';
    objectUrl = URL.createObjectURL(file);
    setImage(objectUrl);
  };

  pick.addEventListener('click', () => input.click());
  drop.addEventListener('click', () => input.click());
  input.addEventListener('change', () => useFile(input.files && input.files[0]));
  removeBtn.addEventListener('click', () => {
    input.value = '';
    removeFlag.value = '1';
    showError('');
    setImage(null);
    pick.focus();
  });
  ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (ev) => {
    ev.preventDefault();
    drop.classList.add('is-dragging');
  }));
  ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, () => drop.classList.remove('is-dragging')));
  drop.addEventListener('drop', (ev) => {
    ev.preventDefault();
    const file = ev.dataTransfer && ev.dataTransfer.files[0];
    if (!file) return;
    try {
      const dt = new DataTransfer();
      dt.items.add(file);
      input.files = dt.files;
    } catch (_) { return; }
    useFile(file);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-cover-field]').forEach(initCoverUpload);
});
