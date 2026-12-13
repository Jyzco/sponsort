// Skrip klien SponSort: modal/dialog, AJAX save & chat, validasi file, draft form, dan navigasi.
function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') || '' : '';
}

function formatBytes(bytes) {
  if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
  if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  if (bytes >= 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${bytes} B`;
}

function showClientToast(message, type = 'info') {
  let stack = document.getElementById('flashToastStack');
  if (!stack) {
    stack = document.createElement('div');
    stack.id = 'flashToastStack';
    stack.className = 'toast-stack';
    stack.setAttribute('aria-live', 'polite');
    document.body.appendChild(stack);
  }
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.setAttribute('role', ['danger', 'error', 'warn', 'warning'].includes(type) ? 'alert' : 'status');
  el.innerHTML = '<span></span><button type="button" class="toast-close" aria-label="Tutup">&times;</button>';
  el.querySelector('span').textContent = message;
  el.querySelector('button').onclick = () => el.remove();
  stack.appendChild(el);
  if (type === 'success' || type === 'info') {
    setTimeout(() => el.remove(), 4200);
  }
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

async function parseJsonResponse(res) {
  const raw = await res.text();
  try {
    return JSON.parse(raw);
  } catch (_) {
    if (res.status === 401) {
      throw new Error('Sesi berakhir. Silakan masuk kembali.');
    }
    throw new Error('Respons server tidak valid. Silakan muat ulang halaman.');
  }
}

// Toggle simpan privat Event/Company via api/action.php tanpa memicu notifikasi.
async function toggleSaveAjax(btn, actionName, idField, targetId, reloadOnUnsave = false) {
  if (btn.dataset.busy === '1') return;
  btn.dataset.busy = '1';

  const fd = new FormData();
  fd.append('action', actionName);
  fd.append(idField, String(targetId));
  fd.append('csrf_token', getCsrfToken());

  btn.disabled = true;
  try {
    const res = await fetch('api/action.php', { method: 'POST', body: fd });
    const data = await parseJsonResponse(res);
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
    btn.dataset.busy = '0';
  }
}

function appendChatBubble(msg) {
  const box = document.getElementById('chatMessagesBox');
  if (!box) return;
  if (box.querySelector(`[data-msg-id="${msg.message_id}"]`)) return;

  const emptyState = box.querySelector('.empty-state');
  if (emptyState) emptyState.remove();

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

function setChatError(msg) {
  const errEl = document.getElementById('chatError');
  const input = document.getElementById('chatInput');
  if (!errEl) return;
  errEl.textContent = msg || '';
  errEl.hidden = !msg;
  if (input) {
    if (msg) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
  }
}

// Kirim pesan Discussion Room secara AJAX dan tampilkan balasan tanpa reload halaman.
async function submitChatAjax(e) {
  e.preventDefault();
  const form = e.target;
  if (form.dataset.busy === '1') return false;

  const input = document.getElementById('chatInput');
  const convId = form.querySelector('input[name="conversation_id"]').value;
  const body = input.value.trim();
  if (!body) {
    setChatError('Pesan tidak boleh kosong.');
    input.focus();
    return false;
  }

  setChatError('');
  form.dataset.busy = '1';
  const btn = form.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;

  const fd = new FormData();
  fd.append('action', 'send_message');
  fd.append('conversation_id', convId);
  fd.append('body', body);
  fd.append('csrf_token', getCsrfToken());

  try {
    const res = await fetch('api/action.php', { method: 'POST', body: fd });
    const data = await parseJsonResponse(res);
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Gagal mengirim pesan.');
    }
    input.value = '';
    appendChatBubble(data.message);
  } catch (err) {
    const msg = err && err.message ? err.message : 'Gagal mengirim pesan. Periksa koneksi lalu coba lagi.';
    setChatError(msg);
    showClientToast(msg, 'danger');
  } finally {
    form.dataset.busy = '0';
    if (btn) btn.disabled = false;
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
  const noteErr = form.querySelector('[data-reject-note-error]');
  if (textarea) {
    textarea.required = req;
    if (!req) textarea.removeAttribute('aria-invalid');
  }
  if (noteErr && !req) {
    noteErr.textContent = '';
    noteErr.hidden = true;
  }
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
  const noteErr = form.querySelector('[data-reject-note-error]');
  if (!select || !select.value) {
    showClientToast('Pilih alasan penolakan terlebih dahulu.', 'danger');
    if (select) select.focus();
    return false;
  }
  if (req && (!note || !note.value.trim())) {
    if (noteErr) {
      noteErr.textContent = 'Alasan "Other" wajib disertai catatan tambahan.';
      noteErr.hidden = false;
    }
    if (note) {
      note.setAttribute('aria-invalid', 'true');
      note.focus();
    }
    return false;
  }
  if (noteErr) {
    noteErr.textContent = '';
    noteErr.hidden = true;
  }
  if (note) note.removeAttribute('aria-invalid');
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

function setFieldError(input, errEl, message) {
  if (errEl) {
    errEl.textContent = message || '';
    errEl.hidden = !message;
  }
  if (input) {
    if (message) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
  }
}

// Validasi ukuran dan tipe MIME file (PDF/gambar) di sisi klien sebelum unggah.
function initFileValidation(input) {
  const field = input.closest('.field');
  if (!field) return;
  const errEl = field.querySelector('[data-file-error]');
  const metaEl = field.querySelector('[data-file-meta]');
  const maxBytes = Number(input.getAttribute('data-max-bytes')) || 5 * 1024 * 1024;
  const mimes = (input.getAttribute('data-accept-mimes') || '').split(',').map((s) => s.trim()).filter(Boolean);
  const label = input.getAttribute('data-file-label') || 'File';
  const isPdf = mimes.includes('application/pdf');

  const validateNow = (checkRequired = false) => {
    const file = input.files && input.files[0];
    if (!file) {
      if (metaEl) {
        metaEl.textContent = '';
        metaEl.hidden = true;
      }
      if (checkRequired && input.getAttribute('data-required') === '1') {
        setFieldError(input, errEl, `${label} wajib dipilih.`);
        return false;
      }
      setFieldError(input, errEl, '');
      return true;
    }

    if (metaEl) {
      metaEl.textContent = `${file.name} (${formatBytes(file.size)})`;
      metaEl.hidden = false;
    }

    if (file.size <= 0) {
      setFieldError(input, errEl, `${label} kosong (0 byte). Pilih file yang valid.`);
      return false;
    }
    if (file.size > maxBytes) {
      setFieldError(input, errEl, `Ukuran ${label} melebihi batas maksimal ${formatBytes(maxBytes)}.`);
      return false;
    }

    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (isPdf) {
      if (ext !== 'pdf' || (file.type && !['application/pdf', 'application/x-pdf'].includes(file.type))) {
        setFieldError(input, errEl, `${label} harus berformat PDF (.pdf).`);
        return false;
      }
    } else if (mimes.length > 0 && !mimes.includes(file.type)) {
      setFieldError(input, errEl, `${label} harus berupa gambar JPG, PNG, atau WEBP.`);
      return false;
    }

    setFieldError(input, errEl, '');
    return true;
  };

  input._validateFileInput = validateNow;
  input.addEventListener('change', () => validateNow(false));
}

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
  const metaBox = field.querySelector('[data-cover-meta]');
  const maxBytes = Number(field.getAttribute('data-max-bytes')) || 5 * 1024 * 1024;
  const allowed = ['image/jpeg', 'image/png', 'image/webp'];
  let objectUrl = null;
  let coverValid = true;

  const showError = (msg) => {
    coverValid = !msg;
    errorBox.textContent = msg;
    errorBox.hidden = !msg;
    drop.classList.toggle('has-error', Boolean(msg));
    if (msg) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
  };
  const showMeta = (text) => {
    if (!metaBox) return;
    metaBox.textContent = text || '';
    metaBox.hidden = !text;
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
    if (!file) {
      showError('');
      showMeta('');
      return;
    }
    showMeta(`${file.name} (${formatBytes(file.size)})`);
    if (file.size <= 0) {
      input.value = '';
      showError('File foto kosong (0 byte). Pilih gambar yang valid.');
      return;
    }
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

  input._validateFileInput = () => {
    if (!coverValid) return false;
    const f = input.files && input.files[0];
    if (f) {
      useFile(f);
      return coverValid;
    }
    return true;
  };

  pick.addEventListener('click', () => input.click());
  drop.addEventListener('click', () => input.click());
  input.addEventListener('change', () => useFile(input.files && input.files[0]));
  removeBtn.addEventListener('click', () => {
    input.value = '';
    removeFlag.value = '1';
    showError('');
    showMeta('');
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

// Draft sementara berbasis sessionStorage (hanya data non-rahasia, terikat user & tab).
function initFormDraft(form, uid) {
  const formId = form.getAttribute('data-draft-form');
  if (!formId || !uid || uid === '0') return;
  const key = `sponsort_draft:${uid}:${formId}:${window.location.pathname}${window.location.search}`;
  const blockedNames = new Set(['csrf_token', 'form_token', 'action', 'password', 'confirm_password']);

  if (form.getAttribute('data-has-server-old') !== '1') {
    try {
      const saved = window.sessionStorage.getItem(key);
      if (saved) {
        const data = JSON.parse(saved);
        if (data && typeof data === 'object') {
          Object.entries(data).forEach(([name, val]) => {
            if (blockedNames.has(name)) return;
            const els = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
            if (!els.length) return;
            const first = els[0];
            if (first.type === 'file' || first.type === 'password' || first.type === 'hidden') return;
            if (first.type === 'checkbox') {
              if (Array.isArray(val)) {
                els.forEach((cb) => { cb.checked = val.includes(cb.value); });
              } else {
                first.checked = Boolean(val);
              }
            } else {
              first.value = String(val);
            }
          });
        }
      }
    } catch (_) {}
  }

  const saveDraft = () => {
    try {
      const payload = {};
      Array.from(form.elements).forEach((el) => {
        const name = el.name;
        if (!name || blockedNames.has(name)) return;
        if (el.type === 'file' || el.type === 'password' || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') return;
        if (el.type === 'checkbox') {
          if (name.endsWith('[]')) {
            if (!Array.isArray(payload[name])) payload[name] = [];
            if (el.checked) payload[name].push(el.value);
          } else {
            payload[name] = el.checked ? 1 : 0;
          }
        } else {
          payload[name] = el.value;
        }
      });
      window.sessionStorage.setItem(key, JSON.stringify(payload));
    } catch (_) {}
  };

  form.addEventListener('input', saveDraft);
  form.addEventListener('change', saveDraft);
}

// Validasi input wajib, file unggahan, dan batas minimal pilihan (3+2 / event) sebelum submit.
function validateWorkspaceForm(form) {
  let ok = true;
  let firstBad = null;
  const markBad = (el) => {
    if (!firstBad && el) firstBad = el;
    ok = false;
  };

  form.querySelectorAll('input[required]:not([type="file"]):not([type="checkbox"]), select[required], textarea[required]').forEach((el) => {
    const field = el.closest('.field');
    const errEl = field ? field.querySelector('.field-error') : null;
    const raw = (el.value || '').trim();
    let msg = '';
    if (raw === '') {
      msg = 'Bagian ini wajib diisi.';
    } else if (!el.checkValidity()) {
      msg = el.validationMessage || 'Nilai belum valid.';
    }
    if (errEl) {
      setFieldError(el, errEl, msg);
    } else if (msg) {
      el.setAttribute('aria-invalid', 'true');
    } else {
      el.removeAttribute('aria-invalid');
    }
    if (msg) markBad(el);
  });

  form.querySelectorAll('[data-file-validate], [data-cover-input]').forEach((input) => {
    if (typeof input._validateFileInput === 'function' && !input._validateFileInput(true)) {
      markBad(input.classList.contains('sr-only') ? form.querySelector('[data-cover-pick]') : input);
    }
  });

  if (form.id === 'eventForm') {
    const catCount = form.querySelectorAll('input[data-min-group="evCat"]:checked').length;
    const errCat = document.getElementById('errEvCat');
    if (catCount < 1) {
      if (errCat) { errCat.textContent = 'Pilih minimal 1 kategori Event.'; errCat.hidden = false; }
      markBad(form.querySelector('input[data-min-group="evCat"]'));
    } else if (errCat && !errCat.dataset.serverErr) {
      errCat.textContent = '';
      errCat.hidden = true;
    }

    const audCount = form.querySelectorAll('input[data-min-group="evAud"]:checked').length;
    const errAud = document.getElementById('errEvAud');
    if (audCount < 1) {
      if (errAud) { errAud.textContent = 'Pilih minimal 1 target audiens.'; errAud.hidden = false; }
      markBad(form.querySelector('input[data-min-group="evAud"]'));
    } else if (errAud && !errAud.dataset.serverErr) {
      errAud.textContent = '';
      errAud.hidden = true;
    }
  }

  if (form.id === 'prefForm') {
    const aCount = form.querySelectorAll('input[data-group="prefA"]:checked').length;
    const bCount = form.querySelectorAll('input[data-group="prefB"]:checked').length;
    const errA = document.getElementById('errPrefA');
    const errB = document.getElementById('errPrefB');
    if (aCount < 3) {
      if (errA) { errA.textContent = 'Wajib memilih minimal 3 item utama.'; errA.hidden = false; }
      markBad(form.querySelector('input[data-group="prefA"]'));
    } else if (errA) {
      errA.textContent = '';
      errA.hidden = true;
    }
    if (bCount < 2) {
      if (errB) { errB.textContent = 'Wajib memilih minimal 2 item pendukung.'; errB.hidden = false; }
      markBad(form.querySelector('input[data-group="prefB"]'));
    } else if (errB) {
      errB.textContent = '';
      errB.hidden = true;
    }
  }

  if (!ok && firstBad && typeof firstBad.focus === 'function') {
    firstBad.focus();
  }
  return ok;
}

// Inisialisasi pasca-muat: bersihkan draft terkirim, pasang polling chat, dan menu mobile.
document.addEventListener('DOMContentLoaded', () => {
  const uid = document.body ? document.body.getAttribute('data-uid') || '0' : '0';
  const clearList = (document.body && document.body.getAttribute('data-clear-drafts')) || '';
  if (clearList) {
    clearList.split(',').filter(Boolean).forEach((fid) => {
      const prefix = `sponsort_draft:${uid}:${fid}:`;
      try {
        Object.keys(window.sessionStorage).forEach((k) => {
          if (k.startsWith(prefix)) window.sessionStorage.removeItem(k);
        });
      } catch (_) {}
    });
  }

  document.querySelectorAll('a[href*="logout.php"]').forEach((a) => {
    a.addEventListener('click', () => {
      try {
        Object.keys(window.sessionStorage).forEach((k) => {
          if (k.startsWith('sponsort_draft:')) window.sessionStorage.removeItem(k);
        });
      } catch (_) {}
    });
  });

  document.querySelectorAll('dialog').forEach((d) => {
    d.addEventListener('close', () => {
      const t = d._trigger || (d.id === 'appModal' ? appModalTrigger : null);
      if (t && typeof t.focus === 'function') t.focus();
    });
    d.addEventListener('click', (ev) => { if (ev.target === d) d.close(); });
    if (d.getAttribute('data-auto-open') === '1' && !d.open) {
      d.showModal();
    }
  });
  document.querySelectorAll('[data-open-dialog]').forEach((b) => {
    b.addEventListener('click', () => openDialog(b.getAttribute('data-open-dialog'), b));
  });
  document.querySelectorAll('[data-close-dialog]').forEach((b) => {
    b.addEventListener('click', () => { const d = b.closest('dialog'); if (d) d.close(); });
  });

  const account = document.querySelector('details.account');
  if (account) {
    document.addEventListener('click', (ev) => { if (account.open && !account.contains(ev.target)) account.open = false; });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && account.open) { account.open = false; account.querySelector('summary').focus(); }
    });
  }

  const stack = document.getElementById('flashToastStack');
  if (stack) {
    setTimeout(() => {
      stack.querySelectorAll('.toast-success, .toast-info').forEach((t) => t.remove());
    }, 5500);
  }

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

  document.querySelectorAll('[data-file-validate]').forEach(initFileValidation);
  document.querySelectorAll('[data-cover-field]').forEach(initCoverUpload);
  document.querySelectorAll('form[data-draft-form]').forEach((f) => initFormDraft(f, uid));

  document.querySelectorAll('form[method="post" i]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      if (form.dataset.submitting === '1') {
        ev.preventDefault();
        return;
      }
      if (!validateWorkspaceForm(form)) {
        ev.preventDefault();
        return;
      }
      if (ev.defaultPrevented) return;
      form.dataset.submitting = '1';
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.dataset.origHtml = btn.innerHTML;
        const loadingText = btn.getAttribute('data-loading-text');
        if (loadingText) btn.textContent = loadingText;
        btn.disabled = true;
        btn.classList.add('is-loading');
      }
    });
  });

  window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting="1"]').forEach((form) => {
      form.dataset.submitting = '0';
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = false;
        btn.classList.remove('is-loading');
        if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
      }
    });
  });

  const chatInput = document.getElementById('chatInput');
  if (chatInput) {
    chatInput.addEventListener('input', () => setChatError(''));
  }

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

  const firstInvalid = document.querySelector('[aria-invalid="true"], .field-error:not([hidden])');
  if (firstInvalid) {
    const propSection = firstInvalid.closest('#kirimProposal');
    if (propSection) {
      propSection.scrollIntoView({ behavior: 'auto', block: 'start' });
    }
    if (firstInvalid.matches('input, select, textarea')) {
      firstInvalid.focus({ preventScroll: true });
    }
  }
});
