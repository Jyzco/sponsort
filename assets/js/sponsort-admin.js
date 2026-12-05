/*
 * SponSort Admin Verification & Platform Overview Client
 * Powered by SponsortStore (localStorage + IndexedDB + BroadcastChannel)
 */
(() => {
  'use strict';

  if (!window.SponsortStore) return;
  const admin = SponsortStore.requireAuth(['admin']);
  if (!admin) return;

  const root = document.getElementById('adminApp');
  if (!root) return;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const money = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

  function statusPill(status) {
    const map = {
      VERIFIED: 'green', PUBLISHED: 'green', ACCEPTED: 'green', APPROVED: 'green', COMPLETED: 'green', RELEASED: 'green',
      PENDING: 'orange', DRAFT: 'orange', IN_REVIEW: 'orange', REQUESTED: 'orange', UNFUNDED: 'orange', SUBMITTED: 'orange',
      REJECTED: 'red', REVOKED: 'red',
      NEW: 'blue', FUNDED: 'blue'
    };
    const cls = map[status] || 'slate';
    return `<span class="badge ${cls}"><span class="badge-icon"></span>${esc(status)}</span>`;
  }

  const params = new URLSearchParams(window.location.search);
  const ui = {
    tab: params.get('tab') === 'overview' ? 'overview' : 'verifications',
    statusFilter: (params.get('status') || 'ALL').toUpperCase(),
    query: (params.get('q') || '').trim(),
    mobileMenu: false,
    lastTab: ''
  };

  function syncUrl() {
    const next = new URLSearchParams();
    next.set('tab', ui.tab);
    if (ui.tab === 'verifications') {
      if (ui.statusFilter && ui.statusFilter !== 'ALL') next.set('status', ui.statusFilter);
      if (ui.query) next.set('q', ui.query);
    }
    const qs = next.toString();
    history.replaceState(null, '', 'admin-verification.html' + (qs ? '?' + qs : ''));
  }

  function showToast(msg, type = 'success') {
    const reg = document.getElementById('adminToastRegion');
    if (!reg) return;
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = msg;
    reg.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  }

  function openRejectModal(userId, userName) {
    const modalRoot = document.getElementById('adminModalRoot');
    if (!modalRoot) return;
    modalRoot.innerHTML = `
      <div class="modal-backdrop" role="presentation" id="rejectBackdrop">
        <section class="modal" role="dialog" aria-modal="true" aria-label="Tolak Verifikasi Akun">
          <div class="modal-header">
            <div>
              <h2>Tolak Verifikasi Akun</h2>
              <p>${esc(userName)}</p>
            </div>
            <button class="icon-btn" type="button" id="rejectCloseBtn" aria-label="Tutup">&times;</button>
          </div>
          <div class="modal-body">
            <form id="adminRejectForm">
              <div class="field">
                <label for="rej-cat">Kategori Alasan *</label>
                <select id="rej-cat" name="category" required>
                  <option value="Incomplete Information">Incomplete Information</option>
                  <option value="Invalid Organization Email or Identity">Invalid Organization Email or Identity</option>
                  <option value="Unverifiable Organization Details">Unverifiable Organization Details</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="field mt-14">
                <label for="rej-note">Catatan Perbaikan untuk Pengguna</label>
                <textarea id="rej-note" name="note" placeholder="Jelaskan dokumen atau data yang perlu diperbaiki..."></textarea>
              </div>
              <div class="form-actions">
                <button type="button" class="btn btn-outline" id="rejectCancelBtn">Batal</button>
                <button type="submit" class="btn btn-danger">Konfirmasi Penolakan</button>
              </div>
            </form>
          </div>
        </section>
      </div>
    `;
    document.body.style.overflow = 'hidden';
    document.getElementById('rej-cat').focus();
    document.getElementById('rejectBackdrop').addEventListener('click', e => {
      if (e.target.id === 'rejectBackdrop') closeModal();
    });
    document.getElementById('rejectCloseBtn').addEventListener('click', closeModal);
    document.getElementById('rejectCancelBtn').addEventListener('click', closeModal);
    document.getElementById('adminRejectForm').addEventListener('submit', async e => {
      e.preventDefault();
      const fd = new FormData(e.target);
      await adminDecide(userId, 'REJECTED', fd.get('category'), fd.get('note'));
      closeModal();
    });
  }

  async function openPdfModal(proposalId) {
    const modalRoot = document.getElementById('adminModalRoot');
    if (!modalRoot) return;
    try {
      const res = await SponsortStore.getProposalPdfBlobUrl(proposalId);
      const pdfUrl = res.url;
      const filename = res.filename || 'Proposal.pdf';
      modalRoot.innerHTML = `
        <div class="modal-backdrop" role="presentation" id="pdfBackdrop">
          <section class="modal wide" role="dialog" aria-modal="true" aria-label="Preview Proposal PDF">
            <div class="modal-header">
              <div>
                <h2>Preview Proposal PDF</h2>
                <p>${esc(filename)}</p>
              </div>
              <button class="icon-btn" type="button" id="pdfCloseBtn" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
              <div class="doc-preview">
                <strong>${esc(filename)}</strong>
                <iframe title="PDF Proposal Preview" class="doc-frame" src="${esc(pdfUrl)}"></iframe>
              </div>
              <div class="form-actions">
                <a class="btn btn-outline" href="${esc(pdfUrl)}" target="_blank" rel="noopener">Buka di Tab Baru</a>
                <a class="btn btn-secondary" href="${esc(pdfUrl)}" download="${esc(filename)}">Unduh PDF</a>
                <button class="btn btn-primary" type="button" id="pdfDoneBtn">Tutup</button>
              </div>
            </div>
          </section>
        </div>
      `;
      document.body.style.overflow = 'hidden';
      document.getElementById('pdfBackdrop').addEventListener('click', e => {
        if (e.target.id === 'pdfBackdrop') closeModal();
      });
      document.getElementById('pdfCloseBtn').addEventListener('click', closeModal);
      document.getElementById('pdfDoneBtn').addEventListener('click', closeModal);
    } catch (err) {
      showToast(err.message || 'Gagal memuat PDF.', 'error');
    }
  }

  function closeModal() {
    const modalRoot = document.getElementById('adminModalRoot');
    if (modalRoot) modalRoot.innerHTML = '';
    document.body.style.overflow = '';
  }

  async function adminDecide(userId, status, category = '', note = '') {
    try {
      await SponsortStore.dispatch('admin_decide', { userId, status, category, note });
      showToast(`Status akun diperbarui menjadi ${status}.`, 'success');
      render();
    } catch (err) {
      showToast(err.message || 'Gagal memproses keputusan admin.', 'error');
    }
  }

  function render() {
    const snap = SponsortStore.getAdminSnapshot();
    if (!snap) {
      window.location.href = 'login.html';
      return;
    }

    const activeAdmin = snap.admin;
    const nonAdminUsers = (snap.users || []).filter(u => u.role !== 'admin');
    const pendingCount = nonAdminUsers.filter(u => u.status === 'PENDING').length;
    const verifiedCount = nonAdminUsers.filter(u => u.status === 'VERIFIED').length;
    const rejectedCount = nonAdminUsers.filter(u => u.status === 'REJECTED').length;
    const reviewReqCount = nonAdminUsers.filter(u => !!u.reviewRequested).length;

    const orgLookup = {};
    (snap.organizers || []).forEach(o => { orgLookup[o.id] = o; });
    (snap.companies || []).forEach(c => { orgLookup[c.id] = c; });
    const eventLookup = {};
    (snap.events || []).forEach(ev => { eventLookup[ev.id] = ev; });

    const filteredUsers = nonAdminUsers.filter(u => {
      if (ui.statusFilter === 'REQUEST_REVIEW') {
        if (!u.reviewRequested) return false;
      } else if (ui.statusFilter !== 'ALL' && u.status !== ui.statusFilter) {
        return false;
      }
      if (ui.query) {
        const hay = `${u.name || ''} ${u.email || ''} ${u.role || ''}`.toLowerCase();
        if (!hay.includes(ui.query.toLowerCase())) return false;
      }
      return true;
    });

    const animateTab = ui.tab !== ui.lastTab;
    ui.lastTab = ui.tab;
    syncUrl();

    const pills = [
      ['ALL', `Semua (${nonAdminUsers.length})`],
      ['PENDING', `Pending (${pendingCount})`],
      ['VERIFIED', `Verified (${verifiedCount})`],
      ['REJECTED', `Rejected (${rejectedCount})`],
      ['REQUEST_REVIEW', `Request Review (${reviewReqCount})`]
    ];

    const mainHtml = ui.tab === 'verifications'
      ? `
        <div class="page-heading">
          <div>
            <div class="eyebrow">SPONSORT / ADMIN VERIFICATION</div>
            <h1>Verifikasi Akun EO &amp; Company</h1>
            <p>Setujui atau tolak akun yang mendaftar. Perubahan status langsung membuka atau membatasi akses workspace pengguna.</p>
          </div>
        </div>

        <div class="grid-4" style="margin-bottom:24px">
          <div class="card stat-card"><div><div class="stat-label">Total Akun Terdaftar</div><div class="stat-value">${nonAdminUsers.length}</div><div class="stat-foot">EO &amp; Company</div></div></div>
          <div class="card stat-card"><div><div class="stat-label">Menunggu Review</div><div class="stat-value">${pendingCount}</div><div class="stat-foot">Status Pending</div></div></div>
          <div class="card stat-card"><div><div class="stat-label">Terverifikasi</div><div class="stat-value">${verifiedCount}</div><div class="stat-foot">Akses penuh aktif</div></div></div>
          <div class="card stat-card"><div><div class="stat-label">Ditolak / Review</div><div class="stat-value">${rejectedCount}</div><div class="stat-foot">${reviewReqCount} meminta manual review</div></div></div>
        </div>

        <div class="card filter-panel">
          <form id="adminSearchForm" class="filter-line">
            <div class="field" style="flex:2 1 260px">
              <label for="admin-search">Cari Organisasi atau Email</label>
              <input id="admin-search" name="q" placeholder="Cari nama organisasi, perusahaan, atau email..." value="${esc(ui.query)}" />
            </div>
            <button type="submit" class="btn btn-primary">Cari</button>
            <button type="button" class="btn btn-outline" id="adminResetSearch">Reset</button>
          </form>
        </div>

        <div class="filter-pills">
          ${pills.map(([code, label]) => `<button type="button" class="filter-pill ${ui.statusFilter === code ? 'active' : ''}" data-filter-status="${esc(code)}">${esc(label)}</button>`).join('')}
        </div>

        ${!filteredUsers.length
          ? `<div class="card"><div class="empty"><h3>Tidak ada akun pada filter ini</h3><p>Ubah filter status atau kata kunci pencarian untuk melihat akun lainnya.</p></div></div>`
          : filteredUsers.map(u => {
              const org = orgLookup[u.orgId] || {};
              const loc = org.location || '-';
              const desc = org.description || '';
              return `
                <article class="card admin-card" data-user-card="${esc(u.id)}">
                  <div class="admin-card-head">
                    <div class="row align-start">
                      <span class="avatar ${esc(org.color || 'blue')}">${esc((u.name || 'US').slice(0, 2).toUpperCase())}</span>
                      <div>
                        <div class="row wrap" style="gap:8px">
                          <h3 class="mb-0">${esc(u.name)}</h3>
                          <span class="badge ${u.role === 'company' ? 'green' : 'blue'}">${u.role === 'company' ? 'Company' : 'Event Organizer'}</span>
                          ${statusPill(u.status)}
                          ${u.reviewRequested ? '<span class="badge purple">Manual Review Requested</span>' : ''}
                        </div>
                        <div class="muted small" style="margin-top:4px">
                          ${esc(u.email)} &middot; Lokasi: ${esc(loc)} &middot; Pengajuan ke-${Number(u.attempts || 1)} dari 3
                        </div>
                        ${desc ? `<p class="muted small" style="margin:8px 0 0;max-width:68ch">${esc(desc)}</p>` : ''}
                        ${u.status === 'REJECTED' && u.rejectionCategory ? `
                          <div class="info-banner warning" style="margin:12px 0 0">
                            <div>
                              <strong>Alasan Penolakan: ${esc(u.rejectionCategory)}</strong>
                              ${u.rejectionNote ? `<br />${esc(u.rejectionNote)}` : ''}
                            </div>
                          </div>` : ''}
                      </div>
                    </div>
                    <div class="admin-actions">
                      ${u.status !== 'VERIFIED' ? `<button type="button" class="btn btn-primary btn-sm" data-admin-decide="VERIFIED" data-user-id="${esc(u.id)}">Setujui (Verified)</button>` : ''}
                      ${u.status !== 'REJECTED' ? `<button type="button" class="btn btn-danger btn-sm" data-admin-reject="${esc(u.id)}" data-user-name="${esc(u.name)}">Tolak (Rejected)</button>` : ''}
                      ${u.status !== 'PENDING' ? `<button type="button" class="btn btn-outline btn-sm" data-admin-decide="PENDING" data-user-id="${esc(u.id)}">Kembalikan Pending</button>` : ''}
                    </div>
                  </div>
                </article>
              `;
            }).join('')
        }
      `
      : `
        <div class="page-heading">
          <div>
            <div class="eyebrow">SPONSORT / PLATFORM OVERVIEW</div>
            <h1>Ringkasan Event, Proposal &amp; Escrow</h1>
            <p>Pantau seluruh event, proposal PDF, serta kontrak MoU dan escrow yang beredar di platform.</p>
          </div>
        </div>

        <div class="section-heading"><h2>Daftar Event (${(snap.events || []).length})</h2></div>
        <div class="card">
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr><th>Event</th><th>Penyelenggara</th><th>Kategori</th><th>Tanggal</th><th>Target Dana</th><th>Status</th></tr>
              </thead>
              <tbody>
                ${(snap.events || []).map(ev => `
                  <tr>
                    <td><strong>${esc(ev.name)}</strong><br><span class="muted small">${esc(ev.location)}</span></td>
                    <td>${esc(orgLookup[ev.eoId]?.name || ev.eoId)}</td>
                    <td>${esc(ev.category)}</td>
                    <td>${esc(ev.date)}</td>
                    <td class="mono">${money(ev.fundingTarget)}</td>
                    <td>${statusPill(ev.status)}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        </div>

        <div class="section-heading"><h2>Daftar Proposal PDF (${(snap.proposals || []).length})</h2></div>
        <div class="card">
          ${!(snap.proposals || []).length
            ? `<div class="empty"><h3>Belum ada proposal PDF dikirim</h3><p>Proposal yang dikirim EO ke Company akan muncul di tabel ini.</p></div>`
            : `<div class="table-wrap">
                <table class="data-table">
                  <thead>
                    <tr><th>Event</th><th>EO &rarr; Company</th><th>File PDF</th><th>Status</th><th>Waktu Kirim</th><th>Dokumen</th></tr>
                  </thead>
                  <tbody>
                    ${(snap.proposals || []).slice().reverse().map(p => `
                      <tr>
                        <td><strong>${esc(eventLookup[p.eventId]?.name || p.eventId)}</strong></td>
                        <td>${esc((orgLookup[p.eoId]?.name || p.eoId) + ' -> ' + (orgLookup[p.companyId]?.name || p.companyId))}</td>
                        <td>${esc(p.filename || 'Proposal.pdf')}</td>
                        <td>${statusPill(p.status)}</td>
                        <td>${esc(p.sentAt)}</td>
                        <td><button type="button" class="btn btn-outline btn-sm" data-open-pdf="${esc(p.id)}">Buka PDF</button></td>
                      </tr>
                    `).join('')}
                  </tbody>
                </table>
              </div>`
          }
        </div>

        <div class="section-heading"><h2>Daftar Kontrak &amp; Escrow (${(snap.contracts || []).length})</h2></div>
        <div class="card">
          ${!(snap.contracts || []).length
            ? `<div class="empty"><h3>Belum ada kontrak MoU</h3><p>Kontrak digital yang dibuat setelah proposal Accepted akan tampil di sini.</p></div>`
            : `<div class="table-wrap">
                <table class="data-table">
                  <thead>
                    <tr><th>Nomor MoU &amp; Event</th><th>EO &harr; Company</th><th>Nilai &amp; Pencairan</th><th>Status &amp; E-Sign</th></tr>
                  </thead>
                  <tbody>
                    ${(snap.contracts || []).slice().reverse().map(ctr => {
                      const releasedAmt = (ctr.milestones || []).filter(ms => ms.status === 'RELEASED').reduce((sum, ms) => sum + Number(ms.amount || 0), 0);
                      const totalCtr = Math.max(1, Number(ctr.agreedAmount || 0));
                      const pct = Math.min(100, Math.round((releasedAmt / totalCtr) * 100));
                      const signLabel = (ctr.eoSigned && ctr.companySigned) ? 'E-Sign: Lengkap (2/2)' : ((ctr.eoSigned || ctr.companySigned) ? 'E-Sign: 1/2 Pihak' : 'Belum TTD');
                      return `
                        <tr>
                          <td><strong class="mono">${esc(ctr.contractNumber || ctr.id)}</strong><br><span class="muted small">${esc(eventLookup[ctr.eventId]?.name || ctr.eventId)}</span></td>
                          <td>${esc((orgLookup[ctr.eoId]?.name || ctr.eoId) + ' <-> ' + (orgLookup[ctr.companyId]?.name || ctr.companyId))}</td>
                          <td><strong class="mono">${money(ctr.agreedAmount)}</strong><br><span class="muted small mono">${pct}% (${money(releasedAmt)})</span></td>
                          <td>${statusPill(ctr.escrowStatus || 'UNFUNDED')}<br><span class="muted small">${esc(signLabel)}</span></td>
                        </tr>
                      `;
                    }).join('')}
                  </tbody>
                </table>
              </div>`
          }
        </div>
      `;

    root.innerHTML = `
      <div class="sidebar-overlay ${ui.mobileMenu ? 'show' : ''}" id="adminOverlay"></div>
      <aside class="sidebar ${ui.mobileMenu ? 'open' : ''}" id="adminSidebar" aria-label="Navigasi Admin">
        <a href="index.html" class="brand">
          <span class="brand-mark">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>
          </span>
          <span>SponSort<span class="brand-dot">.</span></span>
        </a>
        <div class="sidebar-role-label">ADMIN VERIFIKASI</div>
        <div class="nav-caption">PANEL ADMIN</div>
        <nav class="side-nav">
          <button type="button" class="nav-link ${ui.tab === 'verifications' ? 'active' : ''}" data-admin-tab="verifications">
            <svg class="icon" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
            <span>Verifikasi Akun</span>
            ${pendingCount > 0 ? `<span class="nav-badge">${pendingCount}</span>` : ''}
          </button>
          <button type="button" class="nav-link ${ui.tab === 'overview' ? 'active' : ''}" data-admin-tab="overview">
            <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
            <span>Ringkasan Platform</span>
          </button>
        </nav>

        <div class="sidebar-bottom">
          <div class="sidebar-help">
            <strong>Uji Lintas Role</strong>
            <p>Berpindah ke workspace EO atau Company untuk mengecek dampak verifikasi.</p>
            <div class="sidebar-switch-links">
              <a href="switch_role.html?role=eo">Masuk EO</a>
              <a href="switch_role.html?role=company">Masuk Company</a>
            </div>
          </div>
          <div class="side-account">
            <span class="avatar sm blue">AD</span>
            <div>
              <strong>${esc(activeAdmin.name)}</strong>
              <span>${statusPill('VERIFIED')}</span>
            </div>
          </div>
          <div class="side-footer-actions">
            <a href="index.html">Beranda</a>
            <a href="logout.html" class="danger">Keluar</a>
          </div>
        </div>
      </aside>

      <div class="main-area">
        <header class="topbar">
          <div class="topbar-left">
            <button class="icon-btn menu-toggle" type="button" id="adminMenuToggle" aria-label="Buka menu">
              <svg class="icon" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <div class="breadcrumbs">
              <span>Admin Trust &amp; Safety</span>
              <span>&rsaquo;</span>
              <b>${ui.tab === 'verifications' ? 'Verifikasi Akun' : 'Ringkasan Platform'}</b>
            </div>
          </div>
          <div class="topbar-right">
            <span class="badge accent">ADMIN PANEL</span>
            <div class="user-chip">
              <span class="avatar sm blue">AD</span>
              <div>
                <strong>${esc(activeAdmin.name)}</strong>
                <small>${esc(activeAdmin.email)}</small>
              </div>
            </div>
          </div>
        </header>

        <main class="content">${animateTab ? `<div class="page-enter">${mainHtml}</div>` : mainHtml}</main>
      </div>
      <div id="adminModalRoot"></div>
      <div class="toast-region" id="adminToastRegion" aria-live="polite"></div>
    `;
  }

  root.addEventListener('click', e => {
    const tabBtn = e.target.closest('[data-admin-tab]');
    if (tabBtn) {
      ui.tab = tabBtn.dataset.adminTab === 'overview' ? 'overview' : 'verifications';
      ui.mobileMenu = false;
      render();
      return;
    }
    const filterBtn = e.target.closest('[data-filter-status]');
    if (filterBtn) {
      ui.statusFilter = filterBtn.dataset.filterStatus;
      render();
      return;
    }
    if (e.target.closest('#adminResetSearch')) {
      ui.query = '';
      ui.statusFilter = 'ALL';
      render();
      return;
    }
    if (e.target.closest('#adminMenuToggle')) {
      ui.mobileMenu = !ui.mobileMenu;
      render();
      return;
    }
    if (e.target.closest('#adminOverlay')) {
      ui.mobileMenu = false;
      render();
      return;
    }
    const decideBtn = e.target.closest('[data-admin-decide]');
    if (decideBtn) {
      adminDecide(decideBtn.dataset.userId, decideBtn.dataset.adminDecide);
      return;
    }
    const rejectBtn = e.target.closest('[data-admin-reject]');
    if (rejectBtn) {
      openRejectModal(rejectBtn.dataset.adminReject, rejectBtn.dataset.userName);
      return;
    }
    const pdfBtn = e.target.closest('[data-open-pdf]');
    if (pdfBtn) {
      openPdfModal(pdfBtn.dataset.openPdf);
    }
  });

  root.addEventListener('submit', e => {
    if (e.target && e.target.id === 'adminSearchForm') {
      e.preventDefault();
      ui.query = (e.target.querySelector('[name="q"]')?.value || '').trim();
      render();
    }
  });

  document.addEventListener('keydown', e => {
    const modalRoot = document.getElementById('adminModalRoot');
    if (e.key === 'Escape' && modalRoot && modalRoot.innerHTML !== '') {
      closeModal();
    }
  });

  SponsortStore.subscribe(() => {
    const modalRoot = document.getElementById('adminModalRoot');
    const focusedTag = document.activeElement?.tagName;
    if ((!modalRoot || modalRoot.innerHTML === '') && !['INPUT', 'TEXTAREA', 'SELECT'].includes(focusedTag)) {
      render();
    }
  });

  render();
})();
