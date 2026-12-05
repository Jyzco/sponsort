/*
 * SPONSORT WORKSPACE APPLICATION
 * Full-stack workspace client synced with client-side SponsortStore (localStorage + IndexedDB + BroadcastChannel).
 */
(() => {
'use strict';

const role = document.body.dataset.role;
if (!['eo', 'company'].includes(role) || !window.SponsortStore) return;
if (!SponsortStore.requireAuth([role])) return;

let state = SponsortStore.getScopedState();
if (!state || !state.user) return;

const CONFIG = {
  eo: {
    label: 'Event Organizer',
    short: 'EO Workspace',
    landing: 'discover',
    nav: [
      ['dashboard', 'Dashboard', 'layout-dashboard'],
      ['discover', 'Discover Companies', 'search'],
      ['events', 'My Events', 'calendar-days'],
      ['proposals', 'Proposals', 'file-text'],
      ['contracts', 'Contracts & Escrow', 'file-check'],
      ['messages', 'Messages', 'messages-square'],
      ['reviews', 'Reviews', 'star'],
      ['saved', 'Saved', 'bookmark'],
      ['profile', 'My Profile', 'user-round'],
      ['settings', 'Settings', 'settings']
    ]
  },
  company: {
    label: 'Company',
    short: 'Company Workspace',
    landing: 'dashboard',
    nav: [
      ['dashboard', 'Dashboard', 'layout-dashboard'],
      ['discover', 'Discover Events', 'compass'],
      ['saved', 'Saved', 'bookmark'],
      ['proposals', 'Proposals', 'file-text'],
      ['contracts', 'Contracts & Escrow', 'file-check'],
      ['messages', 'Messages', 'messages-square'],
      ['reviews', 'Reviews', 'star'],
      ['profile', 'My Profile', 'building-2'],
      ['settings', 'Settings', 'settings']
    ]
  }
};

const companyCategories = ['Technology', 'FMCG', 'Finance', 'Education', 'Healthcare', 'Lifestyle', 'Sustainability'];
const eventCategories = ['Workshop', 'Competition', 'Festival', 'Seminar', 'Community Event', 'Exhibition'];
const audiences = ['Mahasiswa', 'Komunitas', 'Profesional', 'Keluarga', 'Pelajar', 'Umum'];
const objectives = ['Brand Awareness', 'CSR/TJSL', 'Community Engagement', 'Lead Generation', 'Product Activation'];
const locations = ['Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Bali', 'Semarang', 'Malang', 'Online'];
const rejectReasons = ['Funding amount too high', 'Sponsorship benefits not suitable', 'Event not relevant', 'Timing not suitable', 'Other'];
const closeReasons = ['Sponsorship target has been fulfilled', 'Sponsorship period has ended', 'Event has been cancelled', 'No longer seeking sponsors', 'Other'];
const acceptanceReasons = ['Relevant to CSR program', 'Target audience matches market', 'Sponsorship benefits suitable', 'Aligns with company goals', 'Other'];

const I = {
  'layout-dashboard': '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
  'calendar-days': '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01"/>',
  'file-text': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
  'messages-square': '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7A8.4 8.4 0 0 1 4 11.5 8.5 8.5 0 0 1 12.5 3a8.5 8.5 0 0 1 8.5 8.5z"/>',
  bookmark: '<path d="M5 4a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v18l-7-4-7 4z"/>',
  'user-round': '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
  'building-2': '<rect x="3" y="3" width="11" height="18" rx="1"/><path d="M14 9h7v12h-7M7 7h3M7 11h3M7 15h3M17 13h1M17 17h1M7 21v-3h3v3"/>',
  settings: '<path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/><path d="m19.4 15 .2.2 1.2 1-1.7 3-1.6-.5-.5-.1-1.7 1-.4 1.6h-3.5l-.4-1.6-1.7-1-2.1.6-1.8-3 1.5-1.4v-2l-1.5-1.4 1.8-3 2.1.6 1.7-1 .4-1.6H15l.4 1.6 1.7 1 2.1-.6 1.7 3-1.5 1.4z"/>',
  compass: '<circle cx="12" cy="12" r="10"/><path d="m16.2 7.8-2.8 5.6-5.6 2.8 2.8-5.6z"/>',
  bell: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  arrow: '<path d="M5 12h14m-7-7 7 7-7 7"/>',
  'chevron-left': '<path d="m15 18-6-6 6-6"/>',
  x: '<path d="M18 6 6 18M6 6l12 12"/>',
  check: '<path d="m5 12 4 4L19 6"/>',
  'check-circle': '<circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/>',
  info: '<circle cx="12" cy="12" r="10"/><path d="M12 11v5M12 8h.01"/>',
  'alert-circle': '<circle cx="12" cy="12" r="10"/><path d="M12 7v6M12 17h.01"/>',
  'map-pin': '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
  calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
  eye: '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
  'lock-keyhole': '<rect x="4" y="10" width="16" height="12" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v3"/>',
  send: '<path d="m22 2-7 20-4-9-9-4zM22 2 11 13"/>',
  'edit-3': '<path d="m15 5 4 4M4 20l4-.7L20 7a2.8 2.8 0 0 0-4-4L4 15z"/>',
  'external-link': '<path d="M14 3h7v7M21 3l-10 10M21 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h6"/>',
  filter: '<path d="M4 6h16M7 12h10M10 18h4"/>',
  menu: '<path d="M3 6h18M3 12h18M3 18h18"/>',
  'refresh-cw': '<path d="M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 14-2l1 5M4 12l1 5a8 8 0 0 0 14-2"/>',
  clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
  'shield-check': '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
  'message-circle': '<path d="M20 11.5a8 8 0 0 1-8 8 8 8 0 0 1-4-.9L3 21l1.7-4.9A8 8 0 1 1 20 11.5Z"/>',
  'log-out': '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
  'file-check': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6m-12 8 3 3 5-5"/>',
  star: '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'
};

const BRAND_MARK_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFF9F0" stroke-width="2" stroke-linecap="round"><path d="M8 12c-2 0-3.5 1.5-3.5 3.5S6 19 8 19s4-3 4-7-2-7-4-7-3.5 1.5-3.5 3.5S6 12 8 12zm8 0c2 0 3.5 1.5 3.5 3.5S18 19 16 19s-4-3-4-7 2-7 4-7 3.5 1.5 3.5 3.5S18 12 16 12z"/></svg>';

const icon = (name, cls = '') => `<svg class="icon ${cls}" viewBox="0 0 24 24" aria-hidden="true">${I[name] || I.info}</svg>`;
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const initials = v => String(v || 'SP').trim().split(/\s+/).slice(0, 2).map(s => s[0]).join('').toUpperCase();
const clean = v => String(v ?? '').trim();
const fmtDate = v => v ? new Date(v + 'T12:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Belum diisi';
const fmtStamp = v => v ? new Date(v).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';
const money = n => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(+n || 0);
const short = v => String(v ?? '').length > 100 ? String(v).slice(0, 98) + '…' : String(v ?? '');
const arr = v => Array.isArray(v) ? v : [];

const myOrgId = () => state.user.orgId;
const isVerified = () => state.user.status === 'VERIFIED';
const orgById = oid => state.organizers.find(o => o.id === oid);
const companyById = cid => state.companies.find(c => c.id === cid);
const eventById = eid => state.events.find(e => e.id === eid);
const currentOrg = () => role === 'eo' ? (orgById(myOrgId()) || { id: myOrgId(), name: state.user.name, color: 'blue', status: state.user.status, categories: [], audiences: [] }) : (companyById(myOrgId()) || { id: myOrgId(), name: state.user.name, color: 'green', status: state.user.status, preferences: { categories: [], audiences: [], objectives: [], locations: [] } });
const ownEvents = () => state.events.filter(e => e.eoId === myOrgId());
const ownProposals = () => state.proposals.filter(p => role === 'eo' ? p.eoId === myOrgId() : p.companyId === myOrgId());
const ownContracts = () => arr(state.contracts).filter(c => role === 'eo' ? c.eoId === myOrgId() : c.companyId === myOrgId());
const contractByProposalId = pid => arr(state.contracts).find(c => c.proposalId === pid);
const orgReviews = oid => arr(state.reviews).filter(r => r.toOrgId === oid);
const avgRating = oid => {
  const list = orgReviews(oid);
  if (!list.length) return null;
  const sum = list.reduce((a, b) => a + (+b.rating || 0), 0);
  return (sum / list.length).toFixed(1);
};
const companyName = cid => companyById(cid)?.name || 'Company';
const organizerName = oid => orgById(oid)?.name || 'Event Organizer';
const canSeeRestricted = ownerStatus => ownerStatus === 'VERIFIED' && isVerified();

const statusBadge = (status) => {
  const k = ({ PUBLISHED: 'green', CLOSED: 'slate', DRAFT: 'orange', NEW: 'blue', IN_REVIEW: 'orange', ACCEPTED: 'green', REJECTED: 'red', VERIFIED: 'green', PENDING: 'orange', APPROVED: 'green', DECLINED: 'slate', REQUESTED: 'orange', UNFUNDED: 'orange', FUNDED: 'blue', COMPLETED: 'green', LOCKED: 'slate', SUBMITTED: 'orange', RELEASED: 'green' })[status] || 'slate';
  const names = { IN_REVIEW: 'In Review', PUBLISHED: 'Published', CLOSED: 'Closed', DRAFT: 'Draft', NEW: 'New', ACCEPTED: 'Accepted', REJECTED: 'Rejected', VERIFIED: 'Verified', PENDING: 'Pending', APPROVED: 'Approved', DECLINED: 'Declined', REQUESTED: 'Pending approval', UNFUNDED: 'Unfunded', FUNDED: 'Escrow Funded', COMPLETED: 'Completed', LOCKED: 'Locked', SUBMITTED: 'Bukti Diunggah', RELEASED: 'Dana Cair' };
  return `<span class="badge ${k}"><span class="badge-icon"></span>${esc(names[status] || status)}</span>`;
};
const empty = (title, desc, btn = '') => `<div class="empty"><div class="empty-icon">${icon('compass', 'large')}</div><h3>${esc(title)}</h3><p>${esc(desc)}</p>${btn}</div>`;
const avatar = (name, color = 'blue', size = '') => `<span class="avatar ${esc(color)} ${size}" aria-label="${esc(name)}">${esc(initials(name))}</span>`;

let ui = {
  page: decodeURIComponent(location.hash.slice(1)) || CONFIG[role].landing,
  tab: 'PUBLISHED',
  filters: {},
  search: '',
  selectedChatId: '',
  notificationsOpen: false,
  mobileMenu: false,
  detail: null,
  busy: false
};
const validPages = new Set(CONFIG[role].nav.map(x => x[0]));
if (!validPages.has(ui.page)) ui.page = CONFIG[role].landing;

function toast(message, type = 'info') {
  let region = document.querySelector('#toast-region');
  if (!region) {
    region = document.createElement('div');
    region.id = 'toast-region';
    region.className = 'toast-region';
    document.body.appendChild(region);
  }
  const el = document.createElement('div');
  el.className = 'toast ' + (type === 'error' ? 'error' : type === 'success' ? 'success' : '');
  el.innerHTML = icon(type === 'error' ? 'alert-circle' : type === 'success' ? 'check-circle' : 'info') + '<span>' + esc(message) + '</span>';
  region.appendChild(el);
  setTimeout(() => el.remove(), 4500);
}

async function apiPost(action, payload = {}) {
  try {
    const data = await SponsortStore.dispatch(action, payload);
    if (data && data.state) {
      state = data.state;
    }
    return data;
  } catch (err) {
    if (/sesi|unauthorized|belum login/i.test(err.message || '')) {
      window.location.href = 'login.html';
    }
    throw err;
  }
}

function requireVerified() {
  if (isVerified()) return true;
  toast('Account Verification Required. Akun Pending/Rejected hanya dapat explore sampai status Verified.', 'error');
  return false;
}

function nav(page) {
  if (!validPages.has(page)) return;
  ui.page = page;
  ui.detail = null;
  ui.mobileMenu = false;
  ui.notificationsOpen = false;
  location.hash = page;
  render();
  window.scrollTo({ top: 0, behavior: 'instant' });
}

function currentHeader() {
  return CONFIG[role].nav.find(n => n[0] === ui.page)?.[1] || 'SponSort';
}

function appShell(animatePage = false) {
  const n = CONFIG[role].nav;
  const acct = state.user;
  const org = currentOrg();
  const notifications = arr(state.notifications);
  const unread = notifications.filter(x => !x.read).length;

  const switcherHtml = acct.isDemo
    ? `<div class="sidebar-help">
        <strong>${icon('shield-check', 'small')} Mode Demo Lintas Role</strong>
        <p>Pindah instan untuk menguji alur EO, Company, dan Admin secara nyata.</p>
        <div class="sidebar-switch-links">
          ${role === 'eo' ? '<a href="switch_role.html?role=company">Masuk Company</a>' : '<a href="switch_role.html?role=eo">Masuk EO</a>'}
          <a href="switch_role.html?role=admin">Admin Panel</a>
        </div>
      </div>`
    : `<div class="sidebar-help">
        <strong>${icon('shield-check', 'small')} Status Akun: ${esc(acct.status)}</strong>
        <p>Semua event, proposal PDF, kontrak, dan percakapan tersimpan aman di browser Anda.</p>
        <a href="index.html" style="color:var(--primary);font-weight:700;font-size:11px">Kembali ke Beranda</a>
      </div>`;

  return `<div class="sidebar-overlay ${ui.mobileMenu ? 'show' : ''}" data-action="close-menu"></div>
<aside class="sidebar ${ui.mobileMenu ? 'open' : ''}" aria-label="Navigasi ${role === 'eo' ? 'Event Organizer' : 'Company'}">
  <a href="index.html" class="brand"><span class="brand-mark">${BRAND_MARK_SVG}</span><span>SponSort<span class="brand-dot">.</span></span></a>
  <div class="sidebar-role-label">${CONFIG[role].short}</div>
  <div class="nav-caption">MAIN MENU</div>
  <nav class="side-nav">${n.filter(x => !['profile', 'settings'].includes(x[0])).map(([key, label, ico]) => `<button type="button" class="nav-link ${ui.page === key ? 'active' : ''}" data-nav="${key}">${icon(ico)}<span>${label}</span>${key === 'proposals' && ownProposals().filter(p => p.status === 'NEW').length ? `<span class="nav-badge">${ownProposals().filter(p => p.status === 'NEW').length}</span>` : ''}</button>`).join('')}</nav>
  <div class="nav-caption">ACCOUNT</div>
  <nav class="side-nav">${n.filter(x => ['profile', 'settings'].includes(x[0])).map(([key, label, ico]) => `<button type="button" class="nav-link ${ui.page === key ? 'active' : ''}" data-nav="${key}">${icon(ico)}<span>${label}</span></button>`).join('')}</nav>
  <div class="sidebar-bottom">
    ${switcherHtml}
    <div class="side-account">${avatar(org.name, org.color, 'sm')}<div><strong>${esc(org.name)}</strong><span>${statusBadge(acct.status)}</span></div></div>
    <div class="side-footer-actions">
      <a href="index.html">Beranda</a>
      <a href="logout.html" class="danger">${icon('log-out', 'small')} Keluar</a>
    </div>
  </div>
</aside>
<div class="main-area">
  <header class="topbar">
    <div class="topbar-left">
      <button class="icon-btn menu-toggle" data-action="toggle-menu" aria-label="Buka menu">${icon('menu')}</button>
      <div class="breadcrumbs"><span>${CONFIG[role].label}</span><span>›</span><b>${currentHeader()}</b></div>
    </div>
    <div class="topbar-right">
      ${acct.isDemo ? '<span class="badge accent">DEMO ACCOUNT</span>' : statusBadge(acct.status)}
      <button class="icon-btn" id="notif-bell-btn" aria-label="Notifikasi" data-action="notifications">${icon('bell')}${unread ? '<span class="notif-dot"></span>' : ''}</button>
      <div class="user-chip">${avatar(org.name, org.color, 'sm')}<div><strong>${esc(org.name)}</strong><small>${esc(acct.email)}</small></div></div>
    </div>
    ${ui.notificationsOpen ? `<div class="notifications"><div class="notif-head space-between"><strong>Notifications ${unread ? `(${unread})` : ''}</strong><button class="btn btn-plain btn-sm" data-action="mark-read">Mark all read</button></div>${notifications.length ? notifications.slice(0, 12).map(a => `<button class="notif-item ${a.read ? '' : 'unread'}" data-action="open-notification" data-id="${esc(a.id)}"><strong>${esc(a.title)}</strong>${esc(a.body)}<br><small>${fmtStamp(a.createdAt)}</small></button>`).join('') : '<div class="notif-empty">Belum ada notifikasi. Aktivitas baru akan muncul di sini.</div>'}</div>` : ''}
  </header>
  <main class="content" id="page-content">${animatePage ? `<div class="page-enter">${renderPageContent()}</div>` : renderPageContent()}</main>
</div>
<div id="modal-root"></div>
<div class="toast-region" id="toast-region" aria-live="polite"></div>`;
}

let lastViewKey = '';
function render() {
  const modalOpen = document.querySelector('#modal-root')?.innerHTML || '';
  const viewKey = ui.detail ? `${ui.detail.kind}:${ui.detail.id}` : ui.page;
  const animatePage = viewKey !== lastViewKey;
  lastViewKey = viewKey;
  document.querySelector('#app').innerHTML = appShell(animatePage);
  if (modalOpen) {
    // Keep active modal untouched if render was triggered programmatically without closeModal
  }
}

function heading(title, sub, buttons = '', eyebrow = 'SPONSORT / ' + CONFIG[role].short) {
  return `<div class="page-heading"><div><div class="eyebrow">${esc(eyebrow)}</div><h1>${esc(title)}</h1><p>${esc(sub)}</p></div><div class="heading-actions">${buttons}</div></div>`;
}

function verifiedBanner() {
  const a = state.user;
  if (a.status === 'VERIFIED') return '';
  return `<div class="info-banner warning">${icon('lock-keyhole')}<div><strong>Account Verification Required (${esc(a.status)})</strong><br />Anda dapat melihat direktori, pencarian, dan detail publik, tetapi Save, Interest, Chat, Create Event, dan Proposal dinonaktifkan hingga diverifikasi Admin. <button class="btn btn-plain btn-sm" data-nav="settings">Lihat status verifikasi</button></div></div>`;
}

function stat(label, value, ico, foot) {
  return `<div class="card stat-card"><div><div class="stat-label">${esc(label)}</div><div class="stat-value">${esc(value)}</div><div class="stat-foot">${esc(foot || '')}</div></div><div class="stat-icon">${icon(ico, 'large')}</div></div>`;
}

function renderPageContent() {
  if (ui.detail) {
    const d = ui.detail;
    if (d.kind === 'event') {
      const e = eventById(d.id);
      if (e) return eventDetail(e);
    }
    if (d.kind === 'company') {
      const c = companyById(d.id);
      if (c) return companyDetail(c);
    }
    if (d.kind === 'organizer') {
      const o = orgById(d.id);
      if (o) return organizerDetail(o);
    }
    if (d.kind === 'proposal') {
      const p = state.proposals.find(x => x.id === d.id);
      if (p) return renderProposalDetail(p);
    }
    if (d.kind === 'contract') {
      const ctr = arr(state.contracts).find(x => x.id === d.id);
      if (ctr) return renderContractDetail(ctr);
    }
    ui.detail = null;
  }
  switch (ui.page) {
    case 'dashboard': return role === 'eo' ? dashboardEO() : dashboardCompany();
    case 'discover': return role === 'eo' ? discoverCompanies() : discoverEvents();
    case 'events': return eventManager();
    case 'proposals': return proposalPage();
    case 'contracts': return contractsPage();
    case 'messages': return messagesPage();
    case 'reviews': return reviewsPage();
    case 'saved': return savedPage();
    case 'profile': return profilePage();
    case 'settings': return settingsPage();
    default: return role === 'eo' ? dashboardEO() : dashboardCompany();
  }
}

function dashboardEO() {
  const events = ownEvents();
  const props = ownProposals();
  const saved = arr(state.saves.eo);
  const chats = arr(state.conversations);
  return `${heading('Dashboard Event Organizer', 'Pantau event, proposal, dan komunikasi dalam satu tempat.', `<button class="btn btn-primary" data-action="create-event">${icon('plus')} Create Event</button>`)}${verifiedBanner()}
<div class="hero"><div class="hero-copy"><div class="eyebrow">YOUR SPONSORSHIP WORKSPACE</div><h2>Bawa ide event Anda ke partner yang tepat.</h2><p>Telusuri direktori Company, baca sponsorship preferences mereka, lalu kirim proposal PDF berdasarkan event yang Anda kelola.</p><button class="btn" data-nav="discover">Discover Companies ${icon('arrow')}</button></div><div class="hero-graphic"><span class="sparkle">✦</span><div class="graphic-card"><span></span><span></span><span></span></div></div></div>
<div class="grid-4">${stat('My Events', events.length, 'calendar-days', `${events.filter(e => e.status === 'PUBLISHED').length} Published`)}${stat('Proposals Sent', props.length, 'file-text', `${props.filter(p => p.status === 'IN_REVIEW').length} in review`)}${stat('Viewed Proposals', props.filter(p => p.viewedAt).length, 'eye', 'Dibuka oleh Company')}${stat('Saved Companies', saved.length, 'bookmark', 'Bookmark privat')}</div>
<div class="grid-2">
  <section><div class="section-heading"><h2>My Events</h2><button class="btn btn-plain" data-nav="events">Manage Events ${icon('arrow', 'small')}</button></div><div class="card">${events.length ? events.slice(0, 4).map(e => `<div class="saved-row"><div class="row-main"><strong>${esc(e.name || 'Untitled draft')}</strong><small>${esc(e.category)} · ${fmtDate(e.date)}</small></div>${statusBadge(e.status)}<button class="btn btn-outline btn-sm" data-action="view-event" data-id="${esc(e.id)}">View</button></div>`).join('') : empty('Belum ada event', 'Buat event pertama Anda untuk mulai mencari sponsor.', `<button class="btn btn-primary btn-sm" data-action="create-event">Create Event</button>`)}</div></section>
  <section><div class="section-heading"><h2>Recent Proposal Activity</h2><button class="btn btn-plain" data-nav="proposals">See Proposals ${icon('arrow', 'small')}</button></div><div class="card">${props.length ? props.slice().reverse().slice(0, 4).map(p => `<div class="proposal-row"><div class="row-main"><strong>${esc(companyName(p.companyId))}</strong><small>${esc(eventById(p.eventId)?.name || 'Event')}${p.viewedAt ? ' · Viewed by ' + esc(companyName(p.companyId)) : ''}</small></div>${statusBadge(p.status)}<button class="btn btn-outline btn-sm" data-action="view-proposal" data-id="${esc(p.id)}">Detail</button></div>`).join('') : empty('Belum ada proposal', 'Setelah Anda mengirim proposal PDF ke Company, statusnya akan muncul di sini.', `<button class="btn btn-secondary btn-sm" data-nav="discover">Explore Companies</button>`)}</div></section>
</div>
<div class="section-heading"><h2>Recent Conversations</h2><button class="btn btn-plain" data-nav="messages">Open Messages ${icon('arrow', 'small')}</button></div>
<div class="card">${chats.length ? chats.slice(-3).reverse().map(c => conversationRow(c)).join('') : empty('Belum ada pesan', 'Percakapan baru dari interest Company atau proposal akan tampil di sini.')}</div>`;
}

function dashboardCompany() {
  const saved = arr(state.saves.company);
  const props = ownProposals();
  const chats = arr(state.conversations);
  const recommended = recommendEvents();
  return `${heading('Company Dashboard', 'Temukan peluang sponsorship yang sesuai dengan brand Anda.', `<button class="btn btn-primary" data-nav="discover">${icon('compass')} Discover Events</button>`)}${verifiedBanner()}
<div class="hero"><div class="hero-copy"><div class="eyebrow">DISCOVER MEANINGFUL PARTNERSHIPS</div><h2>Event yang tepat, kesempatan yang lebih besar.</h2><p>Temukan event relevan melalui preferensi brand Anda. Simpan secara privat atau mulai percakapan dengan Event Organizer.</p><button class="btn" data-nav="discover">Explore Opportunities ${icon('arrow')}</button></div><div class="hero-graphic"><span class="sparkle">✧</span><div class="graphic-card"><span></span><span></span><span></span></div></div></div>
<div class="grid-4">${stat('Available Events', activeEvents().length, 'calendar-days', 'Published opportunities')}${stat('Saved Events', saved.length, 'bookmark', 'Hanya Anda yang melihat')}${stat('Incoming Proposals', props.length, 'file-text', `${props.filter(p => p.status === 'NEW').length} New`)}${stat('Conversations', chats.length, 'messages-square', 'Interest dan proposal')}</div>
<div class="section-heading"><div><h2>Recommended Events</h2><p>Dicocokkan dengan Event Categories, Target Audience, Sponsorship Objectives, dan Preferred Location.</p></div><button class="btn btn-plain" data-nav="profile">Edit Preferences ${icon('arrow', 'small')}</button></div>
${recommended === null ? `<div class="card">${empty('Atur Sponsorship Preferences', 'Belum ada preferensi yang dipilih. Tentukan kategori, audiens, objectives, atau lokasi untuk menampilkan rekomendasi.', `<button class="btn btn-primary btn-sm" data-action="edit-preferences">Set Preferences</button>`)}</div>` : recommended.length ? `<div class="catalog-grid">${recommended.slice(0, 3).map(e => eventCard(e, true)).join('')}</div>` : `<div class="card">${empty('Belum ditemukan event yang cocok', 'Belum ada kecocokan dengan preference saat ini. Anda tetap bisa menelusuri semua Published Events.', `<button class="btn btn-secondary btn-sm" data-nav="discover">Discover Events</button>`)}</div>`}
<div class="grid-2">
  <section><div class="section-heading"><h2>Incoming Proposals</h2><button class="btn btn-plain" data-nav="proposals">All Proposals ${icon('arrow', 'small')}</button></div><div class="card">${props.length ? props.slice().reverse().slice(0, 4).map(p => `<div class="proposal-row"><div class="row-main"><strong>${esc(eventById(p.eventId)?.name || 'Event')}</strong><small>From ${esc(organizerName(p.eoId))}</small></div>${statusBadge(p.status)}<button class="btn btn-outline btn-sm" data-action="view-proposal" data-id="${esc(p.id)}">Review</button></div>`).join('') : empty('Belum ada proposal masuk', 'Proposal PDF yang dikirim EO ke Company Anda akan muncul di sini.')}</div></section>
  <section><div class="section-heading"><h2>Saved Events</h2><button class="btn btn-plain" data-nav="saved">View Saved ${icon('arrow', 'small')}</button></div><div class="card">${saved.length ? saved.slice(0, 4).map(s => eventById(s)).filter(Boolean).map(e => `<div class="saved-row"><div class="row-main"><strong>${esc(e.name)}</strong><small>${esc(organizerName(e.eoId))} · ${fmtDate(e.date)}</small></div>${statusBadge(e.status)}<button class="btn btn-outline btn-sm" data-action="view-event" data-id="${esc(e.id)}">View</button></div>`).join('') : empty('Belum ada Saved Event', 'Simpan event yang menarik agar mudah ditemukan lagi.', `<button class="btn btn-secondary btn-sm" data-nav="discover">Explore</button>`)}</div></section>
</div>
<div class="section-heading"><h2>Recent Interest / Chat</h2><button class="btn btn-plain" data-nav="messages">All Messages ${icon('arrow', 'small')}</button></div>
<div class="card">${chats.length ? chats.slice(-3).reverse().map(c => conversationRow(c)).join('') : empty('Belum ada percakapan', 'Gunakan I\'m Interested pada Published Event untuk mengirim pesan ke EO.')}</div>`;
}

function activeEvents() {
  return state.events.filter(e => e.status === 'PUBLISHED');
}

function recommendationMatch(e, p) {
  const pref = p || {};
  const signals = [['categories', [e.category]], ['audiences', arr(e.audiences)], ['objectives', arr(e.objectives)], ['locations', [e.location]]];
  let score = 0;
  const matches = [];
  signals.forEach(([key, eventValues]) => {
    if (arr(pref[key]).some(x => eventValues.includes(x))) {
      score++;
      matches.push(key);
    }
  });
  return { score, matches };
}

function recommendEvents() {
  const p = currentOrg().preferences || { categories: [], audiences: [], objectives: [], locations: [] };
  if (!['categories', 'audiences', 'objectives', 'locations'].some(key => arr(p[key]).length)) return null;
  return activeEvents()
    .map(e => ({ event: e, match: recommendationMatch(e, p) }))
    .filter(x => x.match.score > 0)
    .sort((a, b) => b.match.score - a.match.score)
    .map(x => x.event);
}

function eventCard(e, recommended = false) {
  const saved = arr(state.saves.company).includes(e.id);
  const m = role === 'company' ? recommendationMatch(e, currentOrg().preferences) : { score: 0 };
  return `<article class="card catalog-card"><div class="event-art ${esc(e.color || 'blue')}">${statusBadge(e.status)}</div><div class="catalog-top"><div class="space-between align-start"><span class="eyebrow">${esc(e.category || 'Event')}</span>${recommended && m.score ? `<span class="badge accent">${m.score} preference match</span>` : ''}</div><h3 class="catalog-title">${esc(e.name)}</h3><div class="catalog-sub">by ${esc(organizerName(e.eoId))}</div><div class="event-meta"><span>${icon('calendar', 'small')} ${fmtDate(e.date)}</span><span>${icon('map-pin', 'small')} ${esc(e.location)}</span></div><p class="catalog-desc">${esc(short(e.description))}</p><div class="catalog-tags">${arr(e.audiences).slice(0, 2).map(s => `<span class="chip">${esc(s)}</span>`).join('')}<span class="chip mono">${money(e.fundingTarget)}</span></div></div><div class="catalog-footer"><button class="btn btn-outline btn-sm" data-action="view-event" data-id="${esc(e.id)}">${icon('eye', 'small')} View Details</button>${role === 'company' ? `<button class="btn btn-outline btn-sm ${saved ? 'item-saved' : ''}" data-action="save-event" data-id="${esc(e.id)}" title="Bookmark privat">${icon('bookmark', 'small')} ${saved ? 'Saved' : 'Save'}</button>` : ''}</div></article>`;
}

function companyCard(c) {
  const saved = arr(state.saves.eo).includes(c.id);
  return `<article class="card catalog-card"><div class="catalog-top"><div class="catalog-head">${avatar(c.name, c.color, 'lg')}<div class="row-main"><h3 class="catalog-title">${esc(c.name)}</h3><div class="catalog-sub">${esc(c.industry)}${c.status === 'VERIFIED' ? ' · Verified' : ''}</div><div class="mt-14">${statusBadge(c.status)}</div></div></div><p class="catalog-desc">${esc(short(c.description))}</p><div class="catalog-tags">${canSeeRestricted(c.status) ? arr(c.preferences?.categories).slice(0, 2).map(x => `<span class="chip">${esc(x)}</span>`).join('') : '<span class="chip">Public information only</span>'}</div></div><div class="catalog-footer"><button class="btn btn-outline btn-sm" data-action="view-company" data-id="${esc(c.id)}">${icon('eye', 'small')} View Profile</button><button class="btn btn-outline btn-sm ${saved ? 'item-saved' : ''}" data-action="save-company" data-id="${esc(c.id)}">${icon('bookmark', 'small')} ${saved ? 'Saved' : 'Save'}</button></div></article>`;
}

function optionList(items, selected = '', includeAll = true, label = 'Semua') {
  return `${includeAll ? `<option value="">${esc(label)}</option>` : ''}${items.map(x => `<option value="${esc(x)}" ${String(selected) === x ? 'selected' : ''}>${esc(x)}</option>`).join('')}`;
}

function discoverCompanies() {
  let list = [...state.companies];
  const f = ui.filters;
  const q = clean(ui.search).toLowerCase();
  if (q) list = list.filter(c => [c.name, c.industry, c.description].join(' ').toLowerCase().includes(q));
  if (f.industry) list = list.filter(c => c.industry === f.industry);
  if (f.location) list = list.filter(c => canSeeRestricted(c.status) && c.location === f.location);
  if (f.category) list = list.filter(c => canSeeRestricted(c.status) && arr(c.preferences?.categories).includes(f.category));
  return `${heading('Discover Companies', 'Direktori Company untuk menemukan calon sponsor yang relevan dengan event Anda.')}${verifiedBanner()}
<div class="card filter-panel"><form id="filter-form" data-form="discovery-filter"><div class="filter-line"><div class="field" style="flex:2 1 260px"><label for="search-c">Search Companies</label><div class="search-input">${icon('search')}<input id="search-c" name="query" placeholder="Nama Company, industri, kata kunci..." value="${esc(ui.search)}" /></div></div><div class="field"><label for="filter-industry">Industry</label><select id="filter-industry" name="industry">${optionList(companyCategories, f.industry)}</select></div><div class="field"><label for="filter-location">Location</label><select id="filter-location" name="location">${optionList(locations, f.location)}</select></div><div class="field"><label for="filter-category">Preferred Category</label><select id="filter-category" name="category">${optionList(eventCategories, f.category)}</select></div><button class="btn btn-primary" type="submit">${icon('search', 'small')} Search</button><button class="btn btn-outline" type="button" data-action="reset-filters">Reset</button></div></form><p class="note mb-0 mt-14">Informasi Restricted mengikuti status verifikasi pemilik profil dan status verifikasi akun Anda.</p></div>
<div class="section-heading"><div><h2>Explore Sponsor Directory</h2><p>${list.length} Company ditemukan.</p></div></div>${list.length ? `<div class="catalog-grid">${list.map(companyCard).join('')}</div>` : `<div class="card">${empty('Company tidak ditemukan', 'Ubah kata kunci atau filter pencarian untuk melihat opsi lainnya.', `<button class="btn btn-secondary btn-sm" data-action="reset-filters">Reset Filter</button>`)}</div>`}`;
}

function discoverEvents() {
  let list = activeEvents();
  const f = ui.filters;
  const q = clean(ui.search).toLowerCase();
  if (q) list = list.filter(e => [e.name, e.category, e.location, e.description, organizerName(e.eoId)].join(' ').toLowerCase().includes(q));
  if (f.category) list = list.filter(e => e.category === f.category);
  if (f.location) list = list.filter(e => e.location === f.location);
  if (f.audience) list = list.filter(e => arr(e.audiences).includes(f.audience));
  if (f.dateFrom) list = list.filter(e => e.date >= f.dateFrom);
  if (f.dateTo) list = list.filter(e => e.date <= f.dateTo);
  if (f.fundingMax) list = list.filter(e => (+e.fundingTarget) <= +f.fundingMax);
  if (f.fundingMin) list = list.filter(e => (+e.fundingTarget) >= +f.fundingMin);

  if (f.sort === 'recommended') {
    const pref = currentOrg().preferences;
    list.sort((a, b) => recommendationMatch(b, pref).score - recommendationMatch(a, pref).score);
  } else if (f.sort === 'eventDate') {
    list.sort((a, b) => a.date.localeCompare(b.date));
  } else if (f.sort === 'fundingLow') {
    list.sort((a, b) => (+a.fundingTarget) - (+b.fundingTarget));
  } else if (f.sort === 'fundingHigh') {
    list.sort((a, b) => (+b.fundingTarget) - (+a.fundingTarget));
  } else if (f.sort === 'newest') {
    list.sort((a, b) => String(b.createdAt || '').localeCompare(String(a.createdAt || '')));
  }

  return `${heading('Discover Events', 'Jelajahi peluang sponsorship, filter event, lalu evaluasi detail sebelum menghubungi EO.')}${verifiedBanner()}
<div class="card filter-panel"><form id="filter-form" data-form="discovery-filter"><div class="filter-line"><div class="field" style="flex:2 1 240px"><label for="search-e">Search Events</label><div class="search-input">${icon('search')}<input id="search-e" name="query" placeholder="Cari event, kategori, EO..." value="${esc(ui.search)}" /></div></div><div class="field"><label for="ev-f-cat">Category</label><select id="ev-f-cat" name="category">${optionList(eventCategories, f.category)}</select></div><div class="field"><label for="ev-f-loc">Location</label><select id="ev-f-loc" name="location">${optionList(locations, f.location)}</select></div><div class="field"><label for="ev-f-aud">Target Audience</label><select id="ev-f-aud" name="audience">${optionList(audiences, f.audience)}</select></div></div><div class="filter-line mt-14"><div class="field"><label for="ev-f-d1">Event Date from</label><input id="ev-f-d1" name="dateFrom" type="date" value="${esc(f.dateFrom || '')}" /></div><div class="field"><label for="ev-f-d2">Event Date to</label><input id="ev-f-d2" name="dateTo" type="date" value="${esc(f.dateTo || '')}" /></div><div class="field"><label for="ev-f-min">Min Funding Target (Rp)</label><input id="ev-f-min" name="fundingMin" type="number" min="0" placeholder="0" value="${esc(f.fundingMin || '')}" /></div><div class="field"><label for="ev-f-max">Max Funding Target (Rp)</label><input id="ev-f-max" name="fundingMax" type="number" min="0" placeholder="Tidak dibatasi" value="${esc(f.fundingMax || '')}" /></div><div class="field"><label for="ev-f-sort">Sort By</label><select id="ev-f-sort" name="sort"><option value="">Default</option>${[['recommended', 'Recommended'], ['newest', 'Newest'], ['eventDate', 'Event Date ↑'], ['fundingLow', 'Funding Target ↑'], ['fundingHigh', 'Funding Target ↓']].map(x => `<option value="${x[0]}" ${f.sort === x[0] ? 'selected' : ''}>${x[1]}</option>`).join('')}</select></div><button type="submit" class="btn btn-primary">${icon('filter', 'small')} Apply Filters</button><button type="button" class="btn btn-outline" data-action="reset-filters">Reset</button></div></form></div>
<div class="section-heading"><div><h2>Published Opportunities</h2><p>${list.length} event aktif tersedia. Draft dan Closed tidak ditawarkan sebagai peluang baru.</p></div></div>${list.length ? `<div class="catalog-grid">${list.map(e => eventCard(e, false)).join('')}</div>` : `<div class="card">${empty('Tidak ada Event yang cocok', 'Coba ubah keyword, target dana, atau filter lain.', `<button class="btn btn-secondary btn-sm" data-action="reset-filters">Reset Filter</button>`)}</div>`}`;
}

function eventDetail(e) {
  const owner = orgById(e.eoId);
  const saved = arr(state.saves.company).includes(e.id);
  const isOwner = role === 'eo' && e.eoId === myOrgId();
  return `${heading(e.name, 'Detail informasi event dan peluang sponsorship.', `<button class="btn btn-outline" data-action="back">${icon('chevron-left', 'small')} Back</button>`)}${verifiedBanner()}
<div class="split-layout"><article class="card"><div class="detail-hero"><div>${statusBadge(e.status)}<h2>${esc(e.name)}</h2><p>Organized by ${esc(owner?.name || 'EO')}</p></div></div><div class="detail-body"><div class="chips"><span class="chip match">${esc(e.category)}</span><span class="chip">${fmtDate(e.date)}</span><span class="chip">${esc(e.location)}</span></div><h3 class="mt-22">About this Event</h3><p>${esc(e.description)}</p><div class="divider"></div><h3>Event Information</h3><div class="kv"><span>Category</span><span>${esc(e.category)}</span></div><div class="kv"><span>Event Date</span><span>${fmtDate(e.date)}</span></div><div class="kv"><span>Location</span><span>${esc(e.location)}</span></div><div class="kv"><span>Target Audience</span><span>${arr(e.audiences).map(esc).join(', ') || 'Belum diisi'}</span></div><div class="kv"><span>Funding Target</span><span class="mono">${money(e.fundingTarget)}</span></div>${e.sponsorInfo ? `<div class="divider"></div><h3>Sponsorship Information</h3><p>${esc(e.sponsorInfo)}</p>` : ''}${e.status === 'CLOSED' && e.closeReason ? `<div class="info-banner warning mt-14">${icon('alert-circle')}<span>Alasan Penutupan: ${esc(e.closeReason)}</span></div>` : ''}<div class="info-banner mt-14">${icon('info')}<span>Funding Target adalah kebutuhan pendanaan event, bukan pembayaran atau transaksi melalui SponSort.</span></div></div></article>
<aside class="stack"><div class="card pad"><span class="eyebrow">EVENT ORGANIZER</span><div class="row mt-14">${avatar(owner?.name || 'EO', owner?.color, 'lg')}<div><h3 class="mb-0">${esc(owner?.name || 'EO')}</h3><div class="muted small">${esc(owner?.type || 'Organizer')}</div></div></div><p class="muted small mt-14">${esc(owner?.description || '')}</p><button class="btn btn-outline w-full" data-action="view-organizer" data-id="${esc(e.eoId)}">View Organizer Profile ${icon('arrow', 'small')}</button></div>
<div class="card pad"><h3>Sponsorship Actions</h3>${e.status === 'CLOSED' ? `<div class="info-banner warning">${icon('alert-circle')} Event telah Closed. Interest baru tidak tersedia; histori tetap dapat dibuka.</div>` : ''}${role === 'company' ? `<div class="stack"><button class="btn btn-outline ${saved ? 'item-saved' : ''}" data-action="save-event" data-id="${esc(e.id)}">${icon('bookmark')} ${saved ? 'Remove Saved Event' : 'Save Event'}</button><button class="btn btn-primary" data-action="interest" data-id="${esc(e.id)}" ${e.status !== 'PUBLISHED' ? 'disabled' : ''}>${icon('message-circle')} I'm Interested</button><p class="note">Save bersifat privat. Interest hanya tercatat setelah Anda mengirim pesan ke EO.</p></div>` : isOwner ? `<div class="stack">${e.status !== 'CLOSED' ? `<button class="btn btn-primary" data-action="edit-event" data-id="${esc(e.id)}">${icon('edit-3')} Edit Event</button>` : ''}${e.status === 'PUBLISHED' ? `<button class="btn btn-danger" data-action="close-event" data-id="${esc(e.id)}">Close Event</button>` : ''}<p class="note">Proposal PDF dikirim terpisah dari halaman Profil Company.</p></div>` : '<p class="note">Anda melihat event dari Event Organizer lain.</p>'}</div></aside></div>`;
}

function companyDetail(c) {
  const publicOnly = !canSeeRestricted(c.status);
  const saved = arr(state.saves.eo).includes(c.id);
  const partners = arr(state.permissions).filter(per => per.companyId === c.id && per.status === 'APPROVED');
  const revs = orgReviews(c.id);
  const avg = avgRating(c.id);
  return `${heading(c.name, 'Profil perusahaan, informasi sponsorship, dan jalur mengirim proposal.', `<button class="btn btn-outline" data-action="back">${icon('chevron-left', 'small')} Back</button>`)}${verifiedBanner()}<div class="card profile-header">${avatar(c.name, c.color, 'xl')}<div style="flex:1"><h2>${esc(c.name)}</h2><p>${esc(c.industry)} ${publicOnly ? '· Public profile' : '· ' + esc(c.location)}</p><div class="row wrap mt-14">${statusBadge(c.status)}${avg ? `<span class="badge accent">★ ${esc(avg)} (${revs.length} ulasan)</span>` : ''}</div></div></div>
<div class="split-layout mt-22"><div class="stack"><section class="card profile-section"><h3>About Company</h3><p>${esc(c.description)}</p><div class="kv"><span>Industry</span><span>${esc(c.industry)}</span></div><div class="kv"><span>Location</span><span>${publicOnly ? `<span class="muted">${icon('lock-keyhole', 'small')} Restricted</span>` : esc(c.location || '-')}</span></div><div class="kv"><span>Website</span><span>${publicOnly ? 'Restricted' : esc(c.website || 'Tidak tersedia')}</span></div><div class="kv"><span>Social Media</span><span>${publicOnly ? 'Restricted' : esc(c.social || 'Tidak tersedia')}</span></div></section>
<section class="card profile-section"><h3>Sponsorship Preferences</h3>${publicOnly ? `<div class="info-banner warning">${icon('lock-keyhole')} Informasi ini dibatasi karena status pemilik profil atau akun Anda belum Verified.</div>` : preferenceSummary(c.preferences)}</section>
<section class="card profile-section"><h3>Public Contact</h3>${publicOnly ? `<div class="info-banner warning">${icon('lock-keyhole')} Restricted Information belum tersedia.</div>` : `<div class="kv"><span>Email</span><span>${esc(c.email || 'Tidak disediakan')}</span></div><div class="kv"><span>Phone</span><span>${esc(c.phone || 'Tidak disediakan')}</span></div><div class="kv"><span>PIC</span><span>${esc(c.pic || 'Tidak disediakan')}</span></div>`}</section>
${partners.length ? `<section class="card profile-section"><div class="space-between"><h3>Partner Kami</h3><span class="badge accent">${partners.length} partner</span></div>${partners.map(per => { const org = orgById(per.eoId); return `<div class="saved-row" style="padding:12px 0">${avatar(org?.name || 'EO', org?.color || 'blue', 'sm')}<div class="row-main"><strong>${esc(org?.name || 'Event Organizer')}</strong><small>Approved logo permission</small></div></div>`; }).join('')}</section>` : ''}
${revs.length ? `<section class="card profile-section"><div class="space-between"><h3>Ulasan Kredibilitas</h3><span class="badge accent">★ ${esc(avg)} / 5</span></div>${revs.slice(0, 3).map(r => `<div class="review-card" style="padding:14px 0"><div class="space-between"><strong>${esc(r.fromRole === 'eo' ? organizerName(r.fromOrgId) : companyName(r.fromOrgId))}</strong><span class="review-stars">${'★'.repeat(r.rating)}</span></div><p class="note mb-0 mt-14">${esc(r.comment)}</p></div>`).join('')}</section>` : ''}</div>
<aside class="stack"><div class="card pad"><span class="eyebrow">PARTNERSHIP</span><h3 class="mt-14">Jalin sponsorship yang relevan</h3><p class="muted small">Pilih Published Event milik Anda dan unggah Proposal PDF. Company dapat meninjau dokumen sekaligus berdiskusi melalui chat.</p><div class="stack">${role === 'eo' ? `<button class="btn btn-primary" data-action="send-proposal" data-id="${esc(c.id)}">${icon('send')} Send Proposal</button><button class="btn btn-outline ${saved ? 'item-saved' : ''}" data-action="save-company" data-id="${esc(c.id)}">${icon('bookmark')} ${saved ? 'Remove Saved' : 'Save Company'}</button>` : '<p class="note">Masuk sebagai Event Organizer untuk mengirim proposal.</p>'}</div><div class="divider"></div><p class="note mb-0">Save tidak membuat chat maupun notifikasi kepada Company.</p></div></aside></div>`;
}

function preferenceSummary(p) {
  const pref = p || {};
  return [['Event Categories', pref.categories], ['Target Audience', pref.audiences], ['Sponsorship Objectives', pref.objectives], ['Preferred Location', pref.locations]].map(([name, values]) => `<div class="kv"><span>${name}</span><span>${arr(values).length ? `<span class="chips">${arr(values).map(x => `<span class="chip match">${esc(x)}</span>`).join('')}</span>` : 'Tidak ditentukan'}</span></div>`).join('');
}

function organizerDetail(o) {
  const publicOnly = !canSeeRestricted(o.status);
  const revs = orgReviews(o.id);
  const avg = avgRating(o.id);
  return `${heading(o.name, 'Profil Event Organizer dan informasi organisasi.', `<button class="btn btn-outline" data-action="back">${icon('chevron-left', 'small')} Back</button>`)}<div class="card profile-header">${avatar(o.name, o.color, 'xl')}<div><h2>${esc(o.name)}</h2><p>${esc(o.type)} · ${publicOnly ? 'Public Information' : esc(o.location)}</p><div class="row wrap mt-14">${statusBadge(o.status)}${avg ? `<span class="badge accent">★ ${esc(avg)} (${revs.length} ulasan)</span>` : ''}</div></div></div>
<div class="profile-cols mt-22"><div class="card profile-section"><h3>Organization Information</h3><p>${esc(o.description)}</p><div class="kv"><span>Type</span><span>${esc(o.type)}</span></div><div class="kv"><span>Location</span><span>${publicOnly ? 'Restricted' : esc(o.location)}</span></div><div class="kv"><span>Website</span><span>${publicOnly ? 'Restricted' : esc(o.website || 'Tidak disediakan')}</span></div><div class="kv"><span>Social Media</span><span>${publicOnly ? 'Restricted' : esc(o.social || 'Tidak disediakan')}</span></div></div><div class="card profile-section"><h3>Event & Sponsorship</h3>${publicOnly ? `<div class="info-banner warning">${icon('lock-keyhole')} Restricted: status pemilik atau akun Anda belum Verified.</div>` : `<div class="kv"><span>Event Categories</span><span>${arr(o.categories).map(esc).join(', ') || '-'}</span></div><div class="kv"><span>Target Audience</span><span>${arr(o.audiences).map(esc).join(', ') || '-'}</span></div><div class="kv"><span>Contact Email</span><span>${esc(o.email || 'Tidak disediakan')}</span></div><div class="kv"><span>PIC</span><span>${esc(o.pic || 'Tidak disediakan')}</span></div>`}<div class="divider"></div><h3>Published Events</h3>${state.events.filter(e => e.eoId === o.id && e.status === 'PUBLISHED').map(e => `<div class="saved-row" style="padding-left:0;padding-right:0"><div class="row-main"><strong>${esc(e.name)}</strong><small>${fmtDate(e.date)}</small></div><button class="btn btn-outline btn-sm" data-action="view-event" data-id="${esc(e.id)}">View</button></div>`).join('') || '<p class="muted small">Belum ada event Published.</p>'}</div></div>`;
}

function eventManager() {
  const e = ownEvents().filter(x => x.status === ui.tab);
  return `${heading('My Events', 'Buat, edit, publish, dan tutup event yang Anda kelola.', `<button class="btn btn-primary" data-action="create-event">${icon('plus')} Create Event</button>`)}${verifiedBanner()}
<div class="info-banner">${icon('info')}<span>Lifecycle: Draft -> Published -> Closed. Event Closed tidak bisa dibuka kembali. Proposal PDF diunggah saat Send Proposal, bukan pada form event.</span></div>
<div class="tabs">${['DRAFT', 'PUBLISHED', 'CLOSED'].map(s => `<button class="tab ${ui.tab === s ? 'active' : ''}" data-action="event-tab" data-tab="${s}">${s === 'DRAFT' ? 'Draft' : s === 'PUBLISHED' ? 'Published' : 'Closed'} <span class="count">(${ownEvents().filter(x => x.status === s).length})</span></button>`).join('')}</div>
<div class="card">${e.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>Event</th><th>Category</th><th>Event Date</th><th>Funding Target</th><th>Status</th><th>Action</th></tr></thead><tbody>${e.map(x => `<tr><td><strong>${esc(x.name || 'Untitled Draft')}</strong><br /><span class="muted small">${esc(x.location || 'Lokasi belum diisi')}</span></td><td>${esc(x.category || '-')}</td><td>${fmtDate(x.date)}</td><td class="mono">${x.fundingTarget ? money(x.fundingTarget) : '-'}</td><td>${statusBadge(x.status)}</td><td><div class="row"><button class="btn btn-outline btn-sm" data-action="view-event" data-id="${esc(x.id)}">View</button>${x.status !== 'CLOSED' ? `<button class="btn btn-outline btn-sm" data-action="edit-event" data-id="${esc(x.id)}">Edit</button>` : ''}${x.status === 'PUBLISHED' ? `<button class="btn btn-danger btn-sm" data-action="close-event" data-id="${esc(x.id)}">Close</button>` : ''}</div></td></tr>`).join('')}</tbody></table></div>` : empty(`Belum ada ${ui.tab === 'DRAFT' ? 'Draft' : ui.tab === 'PUBLISHED' ? 'Published' : 'Closed'} Event`, ui.tab === 'CLOSED' ? 'Event yang ditutup akan tetap tampil sebagai histori.' : 'Buat atau ubah event Anda untuk mengisi daftar ini.', `<button class="btn btn-primary btn-sm" data-action="create-event">${icon('plus', 'small')} Create Event</button>`)}</div>`;
}

function eventFormModal(e) {
  const editing = !!e;
  const f = e || { name: '', category: '', date: '', location: '', description: '', audiences: [], fundingTarget: '', sponsorInfo: '', objectives: [] };
  openModal(`<form id="event-form" data-id="${esc(e?.id || '')}"><div class="form-grid"><div class="field full"><label for="ev-name">Event Name <span class="muted">*</span></label><input id="ev-name" name="name" maxlength="120" value="${esc(f.name)}" placeholder="Contoh: Future Leadership Forum" /></div><div class="field"><label for="ev-cat">Category *</label><select id="ev-cat" name="category">${optionList(eventCategories, f.category)}</select></div><div class="field"><label for="ev-date">Event Date *</label><input id="ev-date" type="date" name="date" value="${esc(f.date)}" /></div><div class="field"><label for="ev-location">Location *</label><select id="ev-location" name="location">${optionList(locations, f.location)}</select></div><div class="field"><label for="ev-funding">Funding Target (Rp) *</label><input id="ev-funding" name="fundingTarget" type="number" min="0" step="1000" value="${esc(f.fundingTarget)}" placeholder="50000000" /></div><div class="field full"><label>Target Audience *</label>${checkboxes('audiences', audiences, f.audiences)}</div><div class="field full"><label for="ev-desc">Description *</label><textarea id="ev-desc" name="description" placeholder="Gambaran event dan nilai untuk sponsor">${esc(f.description)}</textarea></div><div class="field full"><label for="ev-extra">Sponsorship Information (optional)</label><textarea id="ev-extra" name="sponsorInfo" placeholder="Informasi benefit, aktivasi, dan peluang kolaborasi...">${esc(f.sponsorInfo)}</textarea><div class="hint">Dokumen Proposal PDF diunggah terpisah saat mengirim proposal ke Company.</div></div><div class="field full"><label>Sponsorship Objectives (optional)</label>${checkboxes('objectives', objectives, f.objectives)}</div></div><div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button>${editing && e.status === 'PUBLISHED' ? '' : '<button type="button" class="btn btn-secondary" data-action="submit-event" data-mode="DRAFT">Save as Draft</button>'}<button type="button" class="btn btn-primary" data-action="submit-event" data-mode="PUBLISHED">${editing && e.status === 'PUBLISHED' ? 'Save Changes' : 'Publish Event'}</button></div></form>`, { title: editing ? 'Edit Event' : 'Create New Event', subtitle: 'Lengkapi detail event Anda. Field wajib dibutuhkan saat Publish.', wide: true });
}

function checkboxes(name, opts, selected = []) {
  return `<div class="checkbox-list">${opts.map(x => `<label class="check-chip"><input type="checkbox" name="${esc(name)}" value="${esc(x)}" ${arr(selected).includes(x) ? 'checked' : ''} /><span>${esc(x)}</span></label>`).join('')}</div>`;
}
function formValue(fd, key) { return clean(fd.get(key)); }
function formArr(fd, key) { return fd.getAll(key).map(clean).filter(Boolean); }

async function submitEvent(mode) {
  if (!requireVerified()) return;
  const f = document.querySelector('#event-form');
  if (!f) return;
  const fd = new FormData(f);
  const old = eventById(f.dataset.id);
  const data = {
    id: f.dataset.id || '',
    mode,
    name: formValue(fd, 'name'),
    category: formValue(fd, 'category'),
    date: formValue(fd, 'date'),
    location: formValue(fd, 'location'),
    description: formValue(fd, 'description'),
    audiences: formArr(fd, 'audiences'),
    fundingTarget: Number(formValue(fd, 'fundingTarget') || 0),
    sponsorInfo: formValue(fd, 'sponsorInfo'),
    objectives: formArr(fd, 'objectives')
  };
  if (mode === 'PUBLISHED' && (!data.name || !data.category || !data.date || !data.location || !data.description || !data.audiences.length || !(data.fundingTarget > 0))) {
    toast('Lengkapi Event Name, Category, Date, Location, Description, Target Audience, dan Funding Target untuk Publish.', 'error');
    return;
  }
  const important = old && old.status === 'PUBLISHED' && (['date', 'location', 'fundingTarget'].some(k => String(old[k]) !== String(data[k])));
  if (important && !confirm('Perubahan Date, Location, atau Funding Target dapat memengaruhi calon sponsor. Simpan perubahan?')) return;

  try {
    await apiPost('save_event', data);
    closeModal();
    ui.tab = old?.status === 'PUBLISHED' ? 'PUBLISHED' : mode;
    ui.detail = null;
    render();
    toast(mode === 'PUBLISHED' ? 'Event berhasil dipublikasikan dan disimpan.' : 'Draft event berhasil disimpan.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function closeEventModal(e) {
  openModal(`<div class="info-banner warning">${icon('alert-circle')}<div>Event yang ditutup tidak dapat dibuka kembali. Saved Event dan chat yang sudah ada tetap tersimpan.</div></div><form id="close-event-form" data-id="${esc(e.id)}"><div class="field"><label for="close-reason">Reason for closing *</label><select id="close-reason" name="reason" required>${optionList(closeReasons, '', true, 'Pilih alasan penutupan')}</select></div><div class="field mt-14"><label for="close-note">Additional explanation (required for Other)</label><textarea id="close-note" name="note" placeholder="Berikan detail tambahan..."></textarea></div><div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-danger" data-action="confirm-close-event">Close Event Permanently</button></div></form>`, { title: `Close ${e.name}`, subtitle: 'Alasan manual close wajib dicatat.' });
}

async function confirmCloseEvent() {
  if (!requireVerified()) return;
  const f = document.querySelector('#close-event-form');
  if (!f) return;
  const fd = new FormData(f);
  const reason = formValue(fd, 'reason');
  const note = formValue(fd, 'note');
  if (!reason || (reason === 'Other' && !note)) {
    toast('Pilih alasan penutupan dan isi penjelasan jika memilih Other.', 'error');
    return;
  }
  try {
    await apiPost('close_event', { id: f.dataset.id, reason, note });
    closeModal();
    ui.tab = 'CLOSED';
    ui.detail = null;
    render();
    toast('Event ditutup permanen. Histori, Saved, dan chat tetap tersimpan.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function proposalPage() {
  const list = ownProposals().slice().reverse();
  return `${heading(role === 'eo' ? 'Sent Proposals' : 'Incoming Proposals', role === 'eo' ? 'Lihat proposal PDF yang Anda kirim dan status respons Company.' : 'Tinjau proposal EO, buka PDF, diskusikan, lalu Accept atau Reject.')}${verifiedBanner()}
<div class="info-banner">${icon('info')}<span>${role === 'eo' ? 'Status NEW akan berubah menjadi IN_REVIEW ketika Company membuka PDF. Viewed indicator tersedia pada detail.' : 'Accepted berarti bersedia melanjutkan penjajakan. Chat tersedia sebelum maupun sesudah keputusan.'}</span></div>
<div class="card">${list.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>Event</th><th>${role === 'eo' ? 'Company' : 'Event Organizer'}</th><th>Submitted</th><th>Status</th><th>${role === 'eo' ? 'Viewed' : 'Document'}</th><th>Action</th></tr></thead><tbody>${list.map(p => `<tr><td><strong>${esc(eventById(p.eventId)?.name || 'Event')}</strong><br><span class="muted small">${esc(p.filename || 'Proposal.pdf')}</span></td><td>${esc(role === 'eo' ? companyName(p.companyId) : organizerName(p.eoId))}</td><td>${fmtStamp(p.sentAt)}</td><td>${statusBadge(p.status)}</td><td>${role === 'eo' ? (p.viewedAt ? 'Viewed · ' + fmtStamp(p.viewedAt) : 'Not viewed yet') : 'PDF'}</td><td><button class="btn btn-outline btn-sm" data-action="view-proposal" data-id="${esc(p.id)}">View Detail</button></td></tr>`).join('')}</tbody></table></div>` : empty(role === 'eo' ? 'Belum ada proposal terkirim' : 'Belum ada proposal masuk', role === 'eo' ? 'Buka Discover Companies dan kirim PDF kepada Company yang sesuai.' : 'Saat EO mengirim proposal ke Company Anda, proposal akan tersedia untuk ditinjau.', role === 'eo' ? `<button class="btn btn-primary btn-sm" data-nav="discover">Discover Companies</button>` : '')}</div>`;
}

function sendProposalModal(c) {
  const es = ownEvents().filter(e => e.status === 'PUBLISHED');
  openModal(`${!es.length ? `<div class="info-banner warning">${icon('alert-circle')} Anda belum memiliki Event Published. Buat dan publish Event sebelum mengirim proposal.</div>` : ''}
<form id="proposal-form" data-company="${esc(c.id)}">
  <div class="field"><label>Recipient Company</label><div class="row">${avatar(c.name, c.color, 'sm')} <strong>${esc(c.name)}</strong></div></div>
  <div class="field mt-22"><label for="proposal-event">Choose Published Event *</label><select id="proposal-event" name="eventId" ${es.length ? '' : 'disabled'}>${es.length ? es.map(e => `<option value="${esc(e.id)}">${esc(e.name)}</option>`).join('') : '<option value="">No Published Event</option>'}</select></div>
  <div class="field mt-14"><label for="proposal-pdf">Upload Proposal PDF (Maks. 5 MB) *</label><input id="proposal-pdf" name="pdf" type="file" accept=".pdf,application/pdf" ${es.length ? '' : 'disabled'} /><div class="space-between wrap"><span class="hint">File PDF disimpan di browser (IndexedDB) dan dapat ditinjau langsung oleh Company.</span><button type="button" class="btn btn-plain btn-sm" data-action="download-sample-pdf">Unduh contoh PDF untuk uji coba</button></div></div>
  <div class="field mt-14"><label for="proposal-note">Pesan Pengantar (opsional)</label><textarea id="proposal-note" name="note" placeholder="Sampaikan ringkasan nilai kerja sama untuk Company..." ${es.length ? '' : 'disabled'}></textarea></div>
  <div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-primary" data-action="submit-proposal" ${es.length ? '' : 'disabled'}>${icon('send')} Send Proposal</button></div>
</form>`, { title: 'Send Sponsorship Proposal', subtitle: `Proposal ditujukan kepada ${c.name} dan selalu terkait satu Event.` });
}

async function submitProposal() {
  if (!requireVerified()) return;
  const form = document.querySelector('#proposal-form');
  if (!form) return;
  const companyId = form.dataset.company;
  const eventId = form.elements.eventId.value;
  const file = form.elements.pdf.files[0];
  const note = clean(form.elements.note?.value || '');
  if (!companyId || !eventId || !file) {
    toast('Pilih Event Published dan lampirkan dokumen Proposal PDF.', 'error');
    return;
  }
  if (!/\.pdf$/i.test(file.name)) {
    toast('File proposal harus berformat .pdf.', 'error');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    toast('Ukuran PDF maksimal 5 MB.', 'error');
    return;
  }

  try {
    const res = await SponsortStore.uploadProposal({ companyId, eventId, note, file });
    if (res && res.state) state = res.state;
    closeModal();
    nav('proposals');
    toast('Proposal PDF berhasil diunggah dan dikirim dengan status NEW.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function partnerPermission(p) {
  return state.permissions.find(x => x.proposalId === p.id);
}

function renderProposalDetail(p) {
  const e = eventById(p.eventId);
  const who = role === 'eo' ? companyName(p.companyId) : organizerName(p.eoId);
  const permission = partnerPermission(p);
  const existingContract = contractByProposalId(p.id);
  return `${heading('Proposal Details', `Sponsorship Proposal · ${e?.name || 'Event'}`, `<button class="btn btn-outline" data-action="back">${icon('chevron-left', 'small')} Back</button>`)}<div class="info-banner">${icon('info')}<span>Accepted membuka jalur Kontrak Digital MoU &amp; Rekening Escrow bertahap (30% / 50% / 20%).</span></div><div class="split-layout"><div class="stack"><div class="card pad"><div class="space-between"><div><span class="eyebrow">PROPOSAL ${esc(p.id)}</span><h2 class="mt-14">${esc(e?.name || 'Event')}</h2><div class="muted small">${role === 'eo' ? 'Sent to' : 'From'} ${esc(who)} · ${fmtStamp(p.sentAt)}</div></div>${statusBadge(p.status)}</div><div class="divider"></div><div class="doc-preview">${icon('file-text')}<strong>${esc(p.filename || 'Proposal.pdf')}</strong><p class="note">Dokumen PDF tersimpan di penyimpanan SponSort.</p><div class="row wrap" style="justify-content:center;margin-top:12px"><button class="btn btn-primary" data-action="open-pdf" data-id="${esc(p.id)}">${icon('eye')} ${role === 'company' ? 'Open PDF & Review' : 'View Proposal PDF'}</button><button type="button" class="btn btn-outline" data-action="download-pdf" data-id="${esc(p.id)}">${icon('external-link', 'small')} Unduh PDF</button></div></div>${p.viewedAt ? `<div class="info-banner success mt-22">${icon('check-circle')} Viewed by ${esc(companyName(p.companyId))} · ${fmtStamp(p.viewedAt)}</div>` : ''}</div>
<div class="card pad"><h3>Contextual Conversation</h3><p class="muted small">Chat untuk proposal ini tersedia sebelum Accept, dan tetap tersedia setelah Accept atau Reject.</p><button class="btn btn-secondary" data-action="open-proposal-chat" data-id="${esc(p.id)}">${icon('messages-square')} Open Proposal Chat</button></div>
${p.status === 'ACCEPTED' ? `<div class="card pad"><div class="space-between"><div><h3>Kontrak Digital MoU &amp; Escrow</h3><p class="muted small mb-0">${existingContract ? `Nomor ${esc(existingContract.contractNumber)} · ${money(existingContract.agreedAmount)}` : 'Proposal telah Accepted. Lanjutkan dengan penyusunan MoU dan pencairan escrow bertahap.'}</p></div>${existingContract ? statusBadge(existingContract.escrowStatus) : ''}</div><div class="mt-14">${existingContract ? `<button class="btn btn-primary" data-action="view-contract" data-id="${esc(existingContract.id)}">${icon('file-check')} Buka Kontrak &amp; Escrow</button>` : `<button class="btn btn-primary" data-action="create-contract-modal" data-id="${esc(p.id)}">${icon('plus')} Buat Kontrak MoU &amp; Escrow</button>`}</div></div>` : ''}
${role === 'eo' && p.status === 'ACCEPTED' && permission ? `<div class="card pad"><h3>Partner Kami · Logo Permission</h3><p class="muted small">Status izin logo terpisah dari status proposal. Menolak izin logo tidak mengubah proposal Accepted.</p><div class="mt-14">${statusBadge(permission.status)}</div>${permission.status === 'REQUESTED' ? `<div class="detail-actions"><button class="btn btn-primary" data-action="logo-approve" data-id="${esc(p.id)}">Approve Logo</button><button class="btn btn-outline" data-action="logo-decline" data-id="${esc(p.id)}">Decline Logo</button></div>` : ''}</div>` : ''}</div>
<aside class="stack"><div class="card pad"><h3>Proposal Status</h3><div class="kv"><span>Current status</span><span>${statusBadge(p.status)}</span></div><div class="kv"><span>Submitted</span><span>${fmtStamp(p.sentAt)}</span></div><div class="kv"><span>Viewed</span><span>${p.viewedAt ? fmtStamp(p.viewedAt) : 'Not yet'}</span></div>${p.decision ? `<div class="kv"><span>Last decision</span><span>${esc(p.decision.category || 'Accepted')}${p.decision.note ? ' · ' + esc(p.decision.note) : ''}</span></div>` : ''}</div>${role === 'company' ? `<div class="card pad"><h3>Respond to Proposal</h3><p class="note">Membuka PDF mengubah NEW menjadi IN_REVIEW secara otomatis. Anda dapat berdiskusi tanpa Accept dahulu.</p>${p.status === 'NEW' ? `<button class="btn btn-secondary w-full" data-action="open-pdf" data-id="${esc(p.id)}">Open PDF to Review</button>` : p.status === 'IN_REVIEW' ? `<div class="stack"><button class="btn btn-primary" data-action="accept-proposal" data-id="${esc(p.id)}">${icon('check')} Accept Proposal</button><button class="btn btn-danger" data-action="reject-proposal" data-id="${esc(p.id)}">${icon('x')} Reject Proposal</button></div>` : p.status === 'ACCEPTED' ? `<div class="stack"><div class="info-banner success">Proposal Accepted.</div><button class="btn btn-danger" data-action="reject-proposal" data-id="${esc(p.id)}">Change to Rejected</button></div>` : `<div class="info-banner warning">Proposal Rejected. Percakapan dan riwayat tetap tersedia.</div>`}</div>` : ''}
<div class="card pad"><h3>Status History</h3><div class="timeline mt-22">${arr(p.decisionHistory).slice().reverse().map(h => `<div class="timeline-item"><strong>${esc(h.status.replace('_', ' '))}</strong><small>${fmtStamp(h.at)}</small>${h.reason ? `<p class="note mb-0">${esc(h.reason)}</p>` : ''}</div>`).join('')}</div></div></aside></div>`;
}

async function openPdf(p) {
  const wasNew = role === 'company' && p.companyId === myOrgId() && p.status === 'NEW';
  try {
    const res = await SponsortStore.getProposalPdfBlobUrl(p.id);
    if (res.state) {
      state = res.state;
      p = state.proposals.find(x => x.id === p.id) || p;
      render();
    }
    if (wasNew) {
      toast('Proposal sekarang berstatus IN_REVIEW. EO dapat melihat viewed indicator.', 'success');
    }
    const pdfUrl = res.url;
    const filename = res.filename || p.filename || 'Proposal.pdf';
    openModal(`<div class="info-banner">${icon('info')}<span>Pratinjau Proposal PDF (${esc(filename)}).</span></div><div class="doc-preview"><strong>${esc(filename)}</strong><iframe title="PDF Proposal Preview" id="pdf-frame" class="doc-frame" src="${esc(pdfUrl)}"></iframe></div><div class="form-actions"><a class="btn btn-outline" href="${esc(pdfUrl)}" target="_blank" rel="noopener">${icon('external-link', 'small')} Buka di Tab Baru</a><a class="btn btn-secondary" href="${esc(pdfUrl)}" download="${esc(filename)}">Unduh PDF</a><button class="btn btn-primary" data-action="close-modal">Close</button></div>`, { title: 'Preview Sponsorship Proposal', subtitle: eventById(p.eventId)?.name || 'Proposal', wide: true });
  } catch (err) {
    toast(err.message || 'Gagal membuka PDF.', 'error');
  }
}

async function downloadPdf(p) {
  try {
    const res = await SponsortStore.getProposalPdfBlobUrl(p.id);
    if (res.state) {
      state = res.state;
      render();
    }
    const a = document.createElement('a');
    a.href = res.url;
    a.download = res.filename || p.filename || 'Proposal.pdf';
    document.body.appendChild(a);
    a.click();
    a.remove();
  } catch (err) {
    toast(err.message || 'Gagal mengunduh PDF.', 'error');
  }
}

function decisionModal(p, type) {
  const accept = type === 'ACCEPTED';
  const list = accept ? acceptanceReasons : rejectReasons;
  openModal(`<form id="decision-form" data-id="${esc(p.id)}" data-status="${esc(type)}"><div class="info-banner ${accept ? '' : 'warning'}">${icon('info')}<span>${accept ? 'Accepted berarti bersedia melanjutkan penjajakan dan akan mengirim request izin logo Partner Kami ke EO.' : 'Reject memerlukan alasan. Chat tetap tersedia; jika sebelumnya Accepted, logo di Partner Kami akan dicabut.'}</span></div><div class="field"><label for="dec-cat">${accept ? 'Accept reason (optional)' : 'Reject reason *'}</label><select id="dec-cat" name="category">${optionList(list, '', true, accept ? 'No reason selected' : 'Choose reason')}</select></div><div class="field mt-14"><label for="dec-note">Additional note ${accept ? '(optional)' : '(required if Other)'}</label><textarea id="dec-note" name="note" placeholder="Tambahkan keterangan jika diperlukan..."></textarea></div><div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn ${accept ? 'btn-primary' : 'btn-danger'}" data-action="confirm-decision">${accept ? 'Accept' : 'Confirm Reject'}</button></div></form>`, { title: accept ? 'Accept Sponsorship Proposal' : 'Reject Sponsorship Proposal', subtitle: 'Keputusan Company atas peluang sponsorship.' });
}

async function confirmDecision() {
  if (!requireVerified()) return;
  const form = document.querySelector('#decision-form');
  if (!form) return;
  const propId = form.dataset.id;
  const decision = form.dataset.status;
  const fd = new FormData(form);
  const category = formValue(fd, 'category');
  const note = formValue(fd, 'note');
  if (decision === 'REJECTED' && (!category || (category === 'Other' && !note))) {
    toast('Pilih Reject reason. Other harus memiliki penjelasan.', 'error');
    return;
  }
  try {
    await apiPost('decide_proposal', { id: propId, decision, category, note });
    closeModal();
    ui.detail = { kind: 'proposal', id: propId };
    render();
    toast(decision === 'ACCEPTED' ? 'Proposal Accepted. Request logo dikirim ke EO.' : 'Proposal Rejected. Chat dan history tetap tersedia.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function decideLogo(pId, permissionStatus) {
  if (!requireVerified()) return;
  try {
    await apiPost('decide_logo', { id: pId, status: permissionStatus });
    render();
    toast(permissionStatus === 'APPROVED' ? 'Logo EO diizinkan tampil pada Partner Kami Company.' : 'Logo tidak ditampilkan; Proposal tetap Accepted.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function contractProgress(ctr) {
  const total = +ctr.agreedAmount || 0;
  const released = arr(ctr.milestones).filter(m => m.status === 'RELEASED').reduce((s, m) => s + (+m.amount || 0), 0);
  const pct = total > 0 ? Math.min(100, Math.round((released / total) * 100)) : 0;
  return { total, released, remaining: Math.max(0, total - released), pct };
}

function contractsPage() {
  const list = ownContracts().slice().reverse();
  const acceptedWithoutContract = ownProposals().filter(p => p.status === 'ACCEPTED' && !contractByProposalId(p.id));
  const totalValue = list.reduce((s, c) => s + (+c.agreedAmount || 0), 0);
  const totalReleased = list.reduce((s, c) => s + contractProgress(c).released, 0);

  return `${heading('Contracts & Escrow', 'Kelola MoU digital (E-Sign), pendanaan escrow, dan pencairan milestone bertahap (30% / 50% / 20%).')}${verifiedBanner()}
<div class="grid-3" style="margin-bottom:22px">
  ${stat('Kontrak Aktif', list.length, 'file-check', `${list.filter(c => c.escrowStatus === 'FUNDED').length} Funded · ${list.filter(c => c.escrowStatus === 'COMPLETED').length} Completed`)}
  ${stat('Total Nilai Kontrak', money(totalValue), 'shield-check', 'Seluruh MoU terdaftar')}
  ${stat('Dana Escrow Cair', money(totalReleased), 'check-circle', 'Terverifikasi per milestone')}
</div>
${acceptedWithoutContract.length ? `<div class="info-banner success">${icon('info')}<div><strong>${acceptedWithoutContract.length} Proposal Accepted siap dibuatkan Kontrak MoU.</strong><div class="row wrap mt-14">${acceptedWithoutContract.map(p => `<button class="btn btn-primary btn-sm" data-action="create-contract-modal" data-id="${esc(p.id)}">Buat MoU · ${esc(eventById(p.eventId)?.name || 'Event')}</button>`).join('')}</div></div></div>` : ''}
<div class="card">${list.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>Nomor MoU &amp; Event</th><th>${role === 'eo' ? 'Company' : 'Event Organizer'}</th><th>Nilai &amp; Progress</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${list.map(c => {
    const pr = contractProgress(c);
    const ev = eventById(c.eventId);
    const other = role === 'eo' ? companyName(c.companyId) : organizerName(c.eoId);
    const signTxt = c.eoSigned && c.companySigned ? 'E-Sign: Lengkap (2/2)' : (c.eoSigned || c.companySigned ? 'E-Sign: 1/2 pihak' : 'Belum TTD');
    return `<tr><td><strong class="mono">${esc(c.contractNumber)}</strong><br><span class="muted small">${esc(ev?.name || 'Event')}</span></td><td>${esc(other)}</td><td><strong class="mono">${money(c.agreedAmount)}</strong><br><span class="muted small mono">${pr.pct}% cair (${money(pr.released)})</span></td><td>${statusBadge(c.escrowStatus)}<br><span class="muted small">${esc(signTxt)}</span></td><td><button class="btn btn-primary btn-sm" data-action="view-contract" data-id="${esc(c.id)}">Kelola Escrow</button></td></tr>`;
  }).join('')}</tbody></table></div>` : empty('Belum ada Kontrak & Escrow', 'Kontrak MoU dapat dibuat setelah Company menerima (Accept) sebuah proposal.', `<button class="btn btn-outline btn-sm" data-nav="proposals">Lihat Proposals</button>`)}</div>`;
}

function renderContractDetail(ctr) {
  const ev = eventById(ctr.eventId);
  const pr = contractProgress(ctr);
  const bothSigned = !!(ctr.eoSigned && ctr.companySigned);
  const mySigned = role === 'eo' ? !!ctr.eoSigned : !!ctr.companySigned;
  const alreadyReviewed = arr(state.reviews).some(r => r.contractId === ctr.id && r.fromOrgId === myOrgId());

  return `${heading(ctr.contractNumber, `Kontrak Digital & Rekening Escrow · ${ev?.name || 'Event'}`, `<button class="btn btn-outline" data-action="back">${icon('chevron-left', 'small')} Back</button>`)}${verifiedBanner()}
<div class="split-layout">
  <div class="stack">
    <section class="card pad">
      <div class="space-between wrap">
        <div><span class="eyebrow">DIGITAL MOU &amp; ESCROW</span><h2 class="mt-14">${esc(ev?.name || 'Event')}</h2><div class="muted small">${esc(organizerName(ctr.eoId))} &harr; ${esc(companyName(ctr.companyId))}</div></div>
        ${statusBadge(ctr.escrowStatus)}
      </div>
      <div class="divider"></div>
      <div class="grid-3" style="grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px">
        <div style="padding:12px 14px;border-radius:12px;background:#f8faff;border:1px solid #e6edf8"><span class="muted small">Total Nilai Kontrak</span><div class="strong mono" style="font-size:15px;margin-top:4px;overflow-wrap:anywhere">${money(pr.total)}</div></div>
        <div style="padding:12px 14px;border-radius:12px;background:#effaf4;border:1px solid #ccead9"><span class="muted small">Sudah Dicairkan</span><div class="strong mono" style="font-size:15px;margin-top:4px;color:#166e50;overflow-wrap:anywhere">${money(pr.released)}</div></div>
        <div style="padding:12px 14px;border-radius:12px;background:#f8faff;border:1px solid #e6edf8"><span class="muted small">Sisa di Escrow</span><div class="strong mono" style="font-size:15px;margin-top:4px;overflow-wrap:anywhere">${money(pr.remaining)}</div></div>
      </div>
      <div class="escrow-progress">
        <div class="space-between small muted"><span>Realisasi Pencairan Escrow</span><span class="mono">${pr.pct}%</span></div>
        <div class="escrow-bar mt-14" style="margin-top:6px"><div class="escrow-bar-fill" style="width:${pr.pct}%"></div></div>
      </div>
      <div class="divider"></div>
      <h3>Ruang Lingkup &amp; Benefit Sponsorship</h3>
      <ul style="margin:10px 0 0;padding-left:18px;display:grid;gap:6px;font-size:13px;color:#394b66">
        ${arr(ctr.benefits).map(b => `<li>${esc(b)}</li>`).join('')}
      </ul>
      <div class="divider"></div>
      <h3>Tanda Tangan Elektronik (E-Sign)</h3>
      <div class="sign-grid">
        <div class="sign-box ${ctr.eoSigned ? 'signed' : ''}">
          <strong>Event Organizer: ${esc(organizerName(ctr.eoId))}</strong>
          <small>${ctr.eoSigned ? `Ditandatangani · ${fmtStamp(ctr.eoSignedAt)}` : 'Menunggu tanda tangan EO'}</small>
        </div>
        <div class="sign-box ${ctr.companySigned ? 'signed' : ''}">
          <strong>Company: ${esc(companyName(ctr.companyId))}</strong>
          <small>${ctr.companySigned ? `Ditandatangani · ${fmtStamp(ctr.companySignedAt)}` : 'Menunggu tanda tangan Company'}</small>
        </div>
      </div>
      <div class="row wrap mt-14">
        ${!mySigned ? `<button class="btn btn-primary" data-action="sign-contract" data-id="${esc(ctr.id)}">${icon('edit-3')} Tanda Tangani MoU (E-Sign)</button>` : ''}
        ${role === 'company' && bothSigned && ctr.escrowStatus === 'UNFUNDED' ? `<button class="btn btn-primary" data-action="fund-escrow" data-id="${esc(ctr.id)}">${icon('shield-check')} Danai Rekening Escrow (${money(ctr.agreedAmount)})</button>` : ''}
        ${!bothSigned ? `<span class="note">Kedua pihak harus menandatangani MoU sebelum Company mendanai Escrow.</span>` : ''}
      </div>
    </section>

    <section class="card pad">
      <div class="space-between wrap">
        <div><h3>Pencairan Bertahap Berbasis Milestone</h3><p class="muted small mb-0">EO mengunggah bukti/LPJ pada tiap tahap, lalu Company memverifikasi untuk mencairkan dana.</p></div>
      </div>
      <div class="stack mt-22">
        ${arr(ctr.milestones).map(m => `<div class="milestone-card">
          <div class="milestone-head">
            <div>
              <strong>${esc(m.title)} (${esc(m.percentage)}%)</strong>
              <div class="mono small muted" style="margin-top:4px">${money(m.amount)}</div>
            </div>
            ${statusBadge(m.status)}
          </div>
          ${m.proofNotes ? `<div class="milestone-proof"><strong>Bukti / LPJ EO:</strong> ${esc(m.proofNotes)}${m.proofUrl ? `<br><span class="muted small">Tautan bukti: ${esc(m.proofUrl)}</span>` : ''}${m.submittedAt ? `<br><span class="muted small">Diunggah: ${fmtStamp(m.submittedAt)}</span>` : ''}</div>` : ''}
          <div class="row wrap mt-14">
            ${role === 'eo' && ctr.escrowStatus === 'FUNDED' && m.status === 'LOCKED' ? `<button class="btn btn-primary btn-sm" data-action="open-milestone-modal" data-id="${esc(ctr.id)}" data-index="${esc(m.index)}">Unggah Bukti / LPJ</button>` : ''}
            ${role === 'company' && ctr.escrowStatus === 'FUNDED' && m.status === 'SUBMITTED' ? `<button class="btn btn-primary btn-sm" data-action="release-milestone" data-id="${esc(ctr.id)}" data-index="${esc(m.index)}">${icon('check')} Verifikasi &amp; Cairkan ${money(m.amount)}</button>` : ''}
            ${m.status === 'RELEASED' && m.releasedAt ? `<span class="note">Dana dicairkan pada ${fmtStamp(m.releasedAt)}</span>` : ''}
          </div>
        </div>`).join('')}
      </div>
    </section>
  </div>

  <aside class="stack">
    <div class="card pad">
      <h3>Ringkasan Kontrak</h3>
      <div class="kv"><span>Nomor MoU</span><span class="mono">${esc(ctr.contractNumber)}</span></div>
      <div class="kv"><span>Status Escrow</span><span>${statusBadge(ctr.escrowStatus)}</span></div>
      <div class="kv"><span>Dibuat</span><span>${fmtStamp(ctr.createdAt)}</span></div>
      ${ctr.fundedAt ? `<div class="kv"><span>Didanai</span><span>${fmtStamp(ctr.fundedAt)}</span></div>` : ''}
      <div class="divider"></div>
      <button class="btn btn-outline w-full" data-action="view-proposal" data-id="${esc(ctr.proposalId)}">Lihat Detail Proposal</button>
    </div>
    ${(ctr.escrowStatus === 'FUNDED' || ctr.escrowStatus === 'COMPLETED') ? `<div class="card pad"><h3>Evaluasi &amp; Rating Dua Arah</h3><p class="note">${alreadyReviewed ? 'Anda sudah mengirim ulasan untuk kontrak ini.' : 'Berikan rating kredibilitas kepada mitra setelah pelaksanaan milestone.'}</p><button class="btn btn-secondary w-full" data-nav="reviews">${icon('star')} ${alreadyReviewed ? 'Lihat Halaman Reviews' : 'Beri Ulasan Mitra'}</button></div>` : ''}
  </aside>
</div>`;
}

function createContractModal(p) {
  const ev = eventById(p.eventId);
  const defaultAmount = ev?.fundingTarget || 50000000;
  openModal(`<form id="create-contract-form" data-proposal="${esc(p.id)}">
  <div class="info-banner">${icon('info')}<span>Kontrak MoU akan membagi dana secara otomatis ke 3 milestone escrow: 30% (Branding), 50% (Hari-H), dan 20% (LPJ Akhir).</span></div>
  <div class="field"><label for="ctr-amount">Nilai Sponsorship Disepakati (Rp) *</label><input id="ctr-amount" name="agreedAmount" type="number" min="100000" step="10000" value="${esc(defaultAmount)}" required /></div>
  <div class="field mt-14"><label for="ctr-benefits">Benefit &amp; Klausul MoU (1 poin per baris) *</label><textarea id="ctr-benefits" name="benefits" required>Logo utama pada panggung &amp; seluruh materi publikasi resmi
Area booth aktivasi eksklusif di lokasi acara
Penyebutan ad-libs MC &amp; kolaborasi media sosial
Laporan pertanggungjawaban (LPJ) &amp; dokumentasi lengkap pasca acara</textarea></div>
  <div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-primary" data-action="submit-create-contract">Buat Draf Kontrak MoU</button></div>
</form>`, { title: 'Buat Kontrak Digital MoU & Escrow', subtitle: ev?.name || 'Sponsorship Agreement' });
}

async function submitCreateContract() {
  if (!requireVerified()) return;
  const f = document.querySelector('#create-contract-form');
  if (!f) return;
  const proposalId = f.dataset.proposal;
  const agreedAmount = Number(f.elements.agreedAmount.value || 0);
  const benefits = String(f.elements.benefits.value || '').split(/\r?\n/).map(clean).filter(Boolean);
  if (!(agreedAmount > 0) || !benefits.length) {
    toast('Isi nilai kontrak dan minimal 1 poin benefit MoU.', 'error');
    return;
  }
  try {
    const res = await apiPost('create_contract', { proposalId, agreedAmount, benefits });
    closeModal();
    ui.page = 'contracts';
    location.hash = 'contracts';
    ui.detail = { kind: 'contract', id: res.contract.id };
    render();
    toast('Kontrak Digital MoU berhasil dibuat. Silakan tanda tangani secara digital.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function signContract(ctrId) {
  if (!requireVerified()) return;
  try {
    await apiPost('sign_contract', { contractId: ctrId });
    render();
    toast('Tanda tangan elektronik MoU berhasil dicatat.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function fundEscrow(ctrId) {
  if (!requireVerified()) return;
  try {
    await apiPost('fund_escrow', { contractId: ctrId });
    render();
    toast('Dana rekening escrow berhasil dikunci (FUNDED).', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function submitMilestoneModal(ctrId, mIndex) {
  openModal(`<form id="milestone-proof-form" data-contract="${esc(ctrId)}" data-index="${esc(mIndex)}">
  <div class="field"><label for="ms-notes">Catatan Realisasi / Ringkasan Bukti *</label><textarea id="ms-notes" name="proofNotes" required placeholder="Jelaskan realisasi pekerjaan, metrik audiens, atau ringkasan LPJ..."></textarea></div>
  <div class="field mt-14"><label for="ms-url">Tautan Dokumen / Foto Dokumentasi (opsional)</label><input id="ms-url" name="proofUrl" type="url" placeholder="https://..." /></div>
  <div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-primary" data-action="submit-milestone-proof">Kirim Bukti Milestone</button></div>
</form>`, { title: `Unggah Bukti Milestone ${mIndex}`, subtitle: 'Setelah dikirim, Company akan meninjau dan mencairkan dana tahap ini.' });
}

async function submitMilestoneProof() {
  if (!requireVerified()) return;
  const f = document.querySelector('#milestone-proof-form');
  if (!f) return;
  const contractId = f.dataset.contract;
  const milestoneIndex = Number(f.dataset.index || 0);
  const proofNotes = clean(f.elements.proofNotes.value);
  const proofUrl = clean(f.elements.proofUrl.value);
  if (!proofNotes) {
    toast('Catatan realisasi bukti wajib diisi.', 'error');
    return;
  }
  try {
    await apiPost('submit_milestone', { contractId, milestoneIndex, proofNotes, proofUrl });
    closeModal();
    render();
    toast(`Bukti Milestone ${milestoneIndex} berhasil dikirim ke Company.`, 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function releaseMilestone(ctrId, mIndex) {
  if (!requireVerified()) return;
  try {
    await apiPost('release_milestone', { contractId: ctrId, milestoneIndex: mIndex });
    render();
    toast(`Dana Milestone ${mIndex} berhasil diverifikasi dan dicairkan ke EO.`, 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function reviewsPage() {
  const myId = myOrgId();
  const received = arr(state.reviews).filter(r => r.toOrgId === myId).slice().reverse();
  const given = arr(state.reviews).filter(r => r.fromOrgId === myId).slice().reverse();
  const eligibleContracts = ownContracts().filter(c =>
    (c.escrowStatus === 'FUNDED' || c.escrowStatus === 'COMPLETED') &&
    !arr(state.reviews).some(r => r.contractId === c.id && r.fromOrgId === myId)
  );
  const avg = avgRating(myId);
  const tagOpts = role === 'eo'
    ? ['Pencairan Escrow Cepat', 'Komunikasi Jelas', 'Partner Kooperatif', 'Brief Terarah']
    : ['Tepat Waktu', 'Eksekusi Branding Prima', 'Komunikasi Responsif', 'LPJ Transparan'];

  return `${heading('Reviews & Credibility', 'Sistem evaluasi reputasi dua arah antara Event Organizer dan Company.')}${verifiedBanner()}
<div class="grid-3" style="margin-bottom:22px">
  ${stat('Rating Reputasi Anda', avg ? `${avg} / 5` : '-', 'star', `${received.length} ulasan diterima`)}
  ${stat('Ulasan Diberikan', given.length, 'check-circle', 'Penilaian ke mitra')}
  ${stat('Siap Diulas', eligibleContracts.length, 'file-check', 'Kontrak yang belum Anda ulas')}
</div>
${eligibleContracts.length ? `<section class="card pad" style="margin-bottom:22px">
  <h3>Tulis Ulasan untuk Mitra</h3>
  <p class="muted small">Pilih kontrak kerja sama yang telah aktif dan berikan penilaian objektif.</p>
  <form id="review-form" data-form="submit-review" class="mt-14">
    <div class="form-grid">
      <div class="field">
        <label for="rev-ctr">Kontrak / Mitra *</label>
        <select id="rev-ctr" name="contractId" required>
          ${eligibleContracts.map(c => {
            const partner = role === 'eo' ? companyName(c.companyId) : organizerName(c.eoId);
            const ev = eventById(c.eventId);
            return `<option value="${esc(c.id)}">${esc(partner)} — ${esc(ev?.name || c.contractNumber)}</option>`;
          }).join('')}
        </select>
      </div>
      <div class="field">
        <label>Rating Bintang *</label>
        <input type="hidden" id="rev-rating-input" name="rating" value="5" />
        <div class="star-picker" id="star-picker">
          ${[1, 2, 3, 4, 5].map(n => `<button type="button" class="star-btn active" data-action="pick-star" data-star="${n}" aria-label="${n} bintang">★</button>`).join('')}
        </div>
      </div>
      <div class="field full">
        <label>Tag Apresiasi (opsional)</label>
        ${checkboxes('tags', tagOpts, [])}
      </div>
      <div class="field full">
        <label for="rev-comment">Ulasan Pengalaman Kolaborasi *</label>
        <textarea id="rev-comment" name="comment" required placeholder="Ceritakan pengalaman bekerja sama pada event dan pencairan milestone..."></textarea>
      </div>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">${icon('send')} Publikasikan Ulasan</button></div>
  </form>
</section>` : ''}
<div class="grid-2">
  <section class="card">
    <div class="pad-sm space-between" style="border-bottom:1px solid #eef1f6"><strong>Ulasan Diterima (${received.length})</strong><span class="badge accent">Public Credibility</span></div>
    ${received.length ? received.map(r => `<div class="review-card"><div class="space-between"><strong>${esc(r.fromRole === 'eo' ? organizerName(r.fromOrgId) : companyName(r.fromOrgId))}</strong><span class="review-stars">${'★'.repeat(r.rating)}${'☆'.repeat(5 - r.rating)}</span></div><div class="muted small">${fmtStamp(r.createdAt)}</div><p style="margin:8px 0;font-size:13px">${esc(r.comment)}</p>${arr(r.tags).length ? `<div class="chips">${r.tags.map(t => `<span class="chip match">${esc(t)}</span>`).join('')}</div>` : ''}</div>`).join('') : empty('Belum ada ulasan diterima', 'Ulasan dari mitra setelah kolaborasi selesai akan tampil di sini.')}
  </section>
  <section class="card">
    <div class="pad-sm space-between" style="border-bottom:1px solid #eef1f6"><strong>Ulasan yang Anda Berikan (${given.length})</strong></div>
    ${given.length ? given.map(r => `<div class="review-card"><div class="space-between"><strong>Untuk ${esc(r.toRole === 'eo' ? organizerName(r.toOrgId) : companyName(r.toOrgId))}</strong><span class="review-stars">${'★'.repeat(r.rating)}${'☆'.repeat(5 - r.rating)}</span></div><div class="muted small">${fmtStamp(r.createdAt)}</div><p style="margin:8px 0;font-size:13px">${esc(r.comment)}</p>${arr(r.tags).length ? `<div class="chips">${r.tags.map(t => `<span class="chip">${esc(t)}</span>`).join('')}</div>` : ''}</div>`).join('') : empty('Belum ada ulasan diberikan', 'Setelah proposal diterima dan kontrak didanai, Anda dapat mengulas mitra.')}
  </section>
</div>`;
}

async function submitReviewForm(form) {
  if (!requireVerified()) return;
  const fd = new FormData(form);
  const contractId = formValue(fd, 'contractId');
  const rating = Number(formValue(fd, 'rating') || 5);
  const tags = formArr(fd, 'tags');
  const comment = formValue(fd, 'comment');
  if (!contractId || !comment) {
    toast('Pilih kontrak dan tuliskan ulasan Anda.', 'error');
    return;
  }
  try {
    await apiPost('submit_review', { contractId, rating, tags, comment });
    render();
    toast('Ulasan kredibilitas berhasil dipublikasikan.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function conversationRow(c) {
  const other = role === 'eo' ? companyName(c.companyId) : organizerName(c.eoId);
  const event = eventById(c.eventId);
  const last = arr(c.messages).at(-1);
  return `<div class="saved-row">${avatar(other, role === 'eo' ? companyById(c.companyId)?.color : orgById(c.eoId)?.color, 'sm')}<div class="row-main"><strong>${esc(other)} · ${c.contextType === 'proposal' ? 'Proposal' : 'Interest'}</strong><small>${esc(event?.name || 'Event')} · ${last ? esc(short(last.text)) : 'Conversation ready'}</small></div><button class="btn btn-outline btn-sm" data-action="open-chat" data-id="${esc(c.id)}">Open Chat</button></div>`;
}

function getMyChats() {
  return arr(state.conversations).slice().sort((a, b) => String(b.lastActivityAt || '').localeCompare(String(a.lastActivityAt || '')));
}

function messagesPage() {
  const list = getMyChats();
  let chat = list.find(c => c.id === ui.selectedChatId);
  if (!chat && list.length) chat = list[0];
  return `${heading('Messages', 'Percakapan dengan konteks Event atau Proposal yang jelas.')}${verifiedBanner()}
<div class="messages-layout"><div class="card messages-list-card"><div class="pad-sm space-between"><strong>Conversations (${list.length})</strong><span class="badge accent">${role === 'eo' ? 'EO' : 'Company'}</span></div><div class="conversation-list">${list.length ? list.map(c => { const other = role === 'eo' ? companyName(c.companyId) : organizerName(c.eoId); const ev = eventById(c.eventId); const last = arr(c.messages).at(-1); return `<button class="conversation-entry ${chat?.id === c.id ? 'active' : ''}" data-action="open-chat" data-id="${esc(c.id)}">${avatar(other, role === 'eo' ? companyById(c.companyId)?.color : orgById(c.eoId)?.color, 'sm')}<span class="row-main"><strong>${esc(other)}</strong><small>${c.contextType === 'interest' ? 'Interest' : 'Proposal'} · ${esc(ev?.name || 'Event')}</small><small>${esc(short(last?.text || 'Klik untuk membuka percakapan'))}</small></span><span class="meta">${new Date(c.lastActivityAt).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })}</span></button>`; }).join('') : empty('Belum ada chat', 'Chat tersedia setelah Company mengirim Interest message atau EO mengirim Proposal PDF.')}</div></div>
${chat ? renderChat(chat) : `<div class="card">${empty('Pilih percakapan', 'Daftar pesan Anda masih kosong. Interest baru tercatat setelah Company menekan Send.')}</div>`}</div>`;
}

function renderChat(c) {
  const recipient = role === 'eo' ? companyName(c.companyId) : organizerName(c.eoId);
  const ev = eventById(c.eventId);
  const proposal = state.proposals.find(p => p.id === c.proposalId);
  const messages = arr(c.messages);
  return `<div class="card chat-panel"><div class="chat-head"><div class="row">${avatar(recipient, role === 'eo' ? companyById(c.companyId)?.color : orgById(c.eoId)?.color, 'sm')}<div><strong>${esc(recipient)}</strong><div class="muted small">${c.contextType === 'interest' ? 'Interest Conversation' : 'Proposal Conversation'}</div></div></div>${c.contextType === 'proposal' ? statusBadge(proposal?.status || 'NEW') : statusBadge(ev?.status || 'PUBLISHED')}</div><div class="context-box"><div class="space-between"><div><strong>${c.contextType === 'interest' ? 'Event Context' : 'Proposal Context'} · ${esc(ev?.name || 'Event')}</strong>${c.contextType === 'interest' ? `Organized by ${esc(organizerName(c.eoId))}` : `Status: ${esc(proposal?.status || 'NEW')} · ${esc(proposal?.filename || 'PDF')}`}</div><button class="btn btn-outline btn-sm" data-action="${c.contextType === 'interest' ? 'view-event' : 'view-proposal'}" data-id="${esc(c.contextType === 'interest' ? c.eventId : c.proposalId)}">View ${c.contextType === 'interest' ? 'Event' : 'Proposal'}</button></div></div>
<div class="chat-stream" id="chat-stream">${messages.length ? messages.map(m => `<div class="bubble ${m.sender === role ? 'mine' : 'other'}">${esc(m.text).replace(/\n/g, '<br>')}<small>${esc(m.sender === 'eo' ? organizerName(c.eoId) : companyName(c.companyId))} · ${fmtStamp(m.sentAt)}</small></div>`).join('') : empty('Conversation Ready', 'Kirim pesan untuk memulai diskusi terkait ' + (c.contextType === 'interest' ? 'event ini.' : 'proposal ini.'))}</div><form class="chat-form" data-form="send-chat" data-id="${esc(c.id)}"><label class="only-sr" for="chat-text">Message</label><textarea id="chat-text" name="message" placeholder="Tulis pesan terkait ${c.contextType === 'interest' ? 'event' : 'proposal'} ini..." ${isVerified() ? '' : 'disabled'} required></textarea><button type="submit" class="btn btn-primary" aria-label="Kirim pesan" ${isVerified() ? '' : 'disabled'}>${icon('send')}</button></form></div>`;
}

function startInterest(e) {
  if (!requireVerified()) return;
  if (e.status !== 'PUBLISHED') {
    toast('Event Closed/Draft tidak dapat menerima Interest baru.', 'error');
    return;
  }
  const existing = state.conversations.find(c => c.contextType === 'interest' && c.eventId === e.id && c.companyId === myOrgId());
  if (existing) {
    ui.selectedChatId = existing.id;
    nav('messages');
    return;
  }
  const organizer = organizerName(e.eoId);
  openModal(`<div class="info-banner">${icon('info')}<span>Menekan I'm Interested belum mencatat Interest. Interest hanya disimpan dan EO baru mendapat notifikasi setelah pesan benar-benar dikirim.</span></div><form id="interest-form" data-event="${esc(e.id)}"><div class="field"><label for="interest-message">Message to ${esc(organizer)} *</label><textarea id="interest-message" name="message" required>Halo ${esc(organizer)}, kami tertarik dengan ${esc(e.name)} dan ingin mendiskusikan peluang sponsorship lebih lanjut.</textarea><span class="hint">Template dapat diedit sebelum dikirim.</span></div><div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-primary" data-action="send-interest">${icon('send')} Send Interest Message</button></div></form>`, { title: `I'm Interested · ${e.name}`, subtitle: 'Mulai chat terkait satu Event.' });
}

async function submitInterest() {
  if (!requireVerified()) return;
  const form = document.querySelector('#interest-form');
  if (!form) return;
  const eventId = form.dataset.event;
  const message = clean(form.elements.message.value);
  if (!message) {
    toast('Pesan tidak boleh kosong.', 'error');
    return;
  }
  try {
    const res = await apiPost('send_interest', { eventId, message });
    closeModal();
    ui.selectedChatId = res.chatId;
    nav('messages');
    toast('Interest berhasil dikirim. EO mendapat notifikasi, percakapan siap dilanjutkan.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function sendChat(form) {
  if (!requireVerified()) return;
  const chatId = form.dataset.id;
  const text = clean(form.elements.message.value);
  if (!text) {
    toast('Masukkan pesan sebelum mengirim.', 'error');
    return;
  }
  try {
    await apiPost('send_message', { chatId, message: text });
    ui.selectedChatId = chatId;
    render();
    document.querySelector('#chat-stream')?.scrollTo(0, 99999);
  } catch (err) {
    toast(err.message, 'error');
  }
}

function savedPage() {
  const ids = arr(state.saves[role]);
  const items = ids.map(s => role === 'eo' ? companyById(s) : eventById(s)).filter(Boolean);
  return `${heading('Saved', role === 'eo' ? 'Company yang Anda simpan secara privat.' : 'Event yang Anda simpan, termasuk Event Closed sebagai histori.')}${verifiedBanner()}
<div class="info-banner">${icon('bookmark')}<span>Save hanya bookmark privat; tidak membuat Interest, chat, atau notifikasi. Item yang sama tidak disimpan ganda.</span></div>
<div class="section-heading"><h2>${role === 'eo' ? 'Saved Companies' : 'Saved Events'} (${items.length})</h2><button class="btn btn-outline btn-sm" data-nav="discover">${icon('search', 'small')} Explore more</button></div>
${items.length ? `<div class="catalog-grid">${items.map(x => role === 'eo' ? companyCard(x) : eventCard(x)).join('')}</div>` : `<div class="card">${empty('Belum ada item tersimpan', `Temukan ${role === 'eo' ? 'Company' : 'Event'} yang menarik lalu klik tombol Save.`, `<button class="btn btn-primary btn-sm" data-nav="discover">Explore ${role === 'eo' ? 'Companies' : 'Events'}</button>`)}</div>`}`;
}

async function toggleSaved(targetId) {
  if (!requireVerified()) return;
  try {
    const res = await apiPost('toggle_save', { targetId });
    render();
    toast(res.saved ? 'Disimpan secara privat. Tidak ada notifikasi yang dikirim.' : 'Item dihapus dari Saved.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function profilePage() {
  const o = currentOrg();
  const isCompany = role === 'company';
  const partner = isCompany ? state.permissions.filter(per => per.companyId === myOrgId() && per.status === 'APPROVED' && state.proposals.some(p => p.id === per.proposalId && p.status === 'ACCEPTED')) : [];
  return `${heading('My Profile', `Kelola profil ${isCompany ? 'Company' : 'Event Organizer'} dan informasi yang dilihat pihak lain.`, `<button class="btn btn-primary" data-action="edit-profile">${icon('edit-3')} Edit Profile</button>`)}${verifiedBanner()}
<div class="card profile-header">${avatar(o.name, o.color, 'xl')}<div style="flex:1"><h2>${esc(o.name)}</h2><p>${esc(isCompany ? o.industry : o.type)} · ${esc(o.location || 'Indonesia')}</p><div class="mt-14">${statusBadge(o.status)}</div></div><span class="badge accent">${isCompany ? 'Company Profile' : 'EO Profile'}</span></div>
<div class="profile-cols mt-22"><section class="card profile-section"><h3>${isCompany ? 'Company Information' : 'Organization Information'}</h3><p>${esc(o.description)}</p><div class="kv"><span>${isCompany ? 'Industry' : 'Organization Type'}</span><span>${esc(isCompany ? o.industry : o.type)}</span></div><div class="kv"><span>Location</span><span>${esc(o.location || 'Belum diisi')}</span></div><div class="kv"><span>Website</span><span>${esc(o.website || 'Belum diisi')}</span></div><div class="kv"><span>Social Media</span><span>${esc(o.social || 'Belum diisi')}</span></div><h3 class="mt-22">Contact Information</h3><div class="kv"><span>Public Email</span><span>${esc(o.email || 'Belum diisi')}</span></div><div class="kv"><span>Phone</span><span>${esc(o.phone || 'Belum diisi')}</span></div><div class="kv"><span>PIC</span><span>${esc(o.pic || 'Belum diisi')}</span></div></section><section class="stack"><div class="card profile-section"><h3>${isCompany ? 'Sponsorship Preferences' : 'Event & Sponsorship Information'}</h3>${isCompany ? `${preferenceSummary(o.preferences)}<div class="mt-22"><button class="btn btn-primary" data-action="edit-preferences">${icon('edit-3', 'small')} Edit Preferences</button></div>` : `<div class="kv"><span>Event Categories</span><span>${arr(o.categories).join(', ') || '-'}</span></div><div class="kv"><span>Target Audience</span><span>${arr(o.audiences).join(', ') || '-'}</span></div><p class="note mt-14">Event yang Anda kelola ditampilkan pada halaman My Events.</p>`}</div>
${isCompany ? `<div class="card profile-section"><div class="space-between"><h3>Partner Kami</h3><span class="badge accent">${partner.length} partner</span></div><p class="note">Logo EO muncul setelah Company Accept proposal dan EO menyetujui izin logo.</p>${partner.length ? partner.map(per => { const org = orgById(per.eoId); return `<div class="saved-row" style="padding:12px 0">${avatar(org?.name || 'EO', org?.color || 'blue', 'sm')}<div class="row-main"><strong>${esc(org?.name || 'Event Organizer')}</strong><small>Approved logo permission</small></div></div>`; }).join('') : `<div class="skeleton-note">Belum ada logo partner yang mendapatkan persetujuan EO.</div>`}</div>` : `<div class="card profile-section"><h3>Profile Visibility</h3><p class="note">Jika profil Anda masih Pending/Rejected, hanya nama, tipe organisasi, dan deskripsi publik yang dapat dilihat pengguna lain. Informasi Restricted terlihat kepada akun Verified bila Anda juga Verified.</p></div>`}</section></div>`;
}

function editProfileModal() {
  const o = currentOrg();
  const company = role === 'company';
  openModal(`<form id="profile-form"><div class="form-grid"><div class="field"><label for="prof-name">${company ? 'Company' : 'Organization'} Name *</label><input id="prof-name" name="name" required value="${esc(o.name)}" /></div><div class="field"><label for="prof-type">${company ? 'Industry' : 'Organization Type'}</label><input id="prof-type" name="type" value="${esc(company ? o.industry : o.type)}" /></div><div class="field full"><label for="prof-desc">Description</label><textarea id="prof-desc" name="description">${esc(o.description)}</textarea></div><div class="field"><label for="prof-loc">Location</label><select id="prof-loc" name="location">${optionList(locations, o.location)}</select></div><div class="field"><label for="prof-web">Website</label><input id="prof-web" name="website" value="${esc(o.website)}" /></div><div class="field"><label for="prof-soc">Social Media</label><input id="prof-soc" name="social" value="${esc(o.social)}" /></div><div class="field"><label for="prof-email">Public Contact Email (optional)</label><input id="prof-email" name="email" type="email" value="${esc(o.email)}" /></div><div class="field"><label for="prof-phone">Phone (optional)</label><input id="prof-phone" name="phone" value="${esc(o.phone)}" /></div><div class="field"><label for="prof-pic">PIC / Contact Person (optional)</label><input id="prof-pic" name="pic" value="${esc(o.pic)}" /></div>${company ? '' : `<div class="field full"><label>Event Categories</label>${checkboxes('categories', eventCategories, o.categories)}</div><div class="field full"><label>Target Audience</label>${checkboxes('audiences', audiences, o.audiences)}</div>`}</div><div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-primary" data-action="save-profile">Save Profile</button></div></form>`, { title: 'Edit My Profile', subtitle: 'Public Contact Email, Phone, dan PIC bersifat opsional.', wide: true });
}

async function saveProfile() {
  const form = document.querySelector('#profile-form');
  if (!form) return;
  const fd = new FormData(form);
  if (!clean(fd.get('name'))) {
    toast('Nama organisasi atau perusahaan tidak boleh kosong.', 'error');
    return;
  }
  const payload = {
    name: formValue(fd, 'name'),
    type: formValue(fd, 'type'),
    description: formValue(fd, 'description'),
    location: formValue(fd, 'location'),
    website: formValue(fd, 'website'),
    social: formValue(fd, 'social'),
    email: formValue(fd, 'email'),
    phone: formValue(fd, 'phone'),
    pic: formValue(fd, 'pic'),
    categories: formArr(fd, 'categories'),
    audiences: formArr(fd, 'audiences')
  };
  try {
    await apiPost('update_profile', payload);
    closeModal();
    render();
    toast('Profil berhasil diperbarui.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function preferencesModal() {
  if (role !== 'company') return;
  const p = currentOrg().preferences || {};
  openModal(`<form id="preferences-form"><p class="muted small">Keempat preference bersifat opsional, dapat diubah kapan saja, dan menjadi faktor pencocokan Recommended Events.</p><div class="field mt-14"><label>Event Categories</label>${checkboxes('categories', eventCategories, p.categories)}</div><div class="field mt-22"><label>Target Audience</label>${checkboxes('audiences', audiences, p.audiences)}</div><div class="field mt-22"><label>Sponsorship Objectives</label>${checkboxes('objectives', objectives, p.objectives)}</div><div class="field mt-22"><label>Preferred Location</label>${checkboxes('locations', locations, p.locations)}</div><div class="form-actions"><button type="button" class="btn btn-outline" data-action="close-modal">Cancel</button><button type="button" class="btn btn-primary" data-action="save-preferences">Save Preferences</button></div></form>`, { title: 'Sponsorship Preferences', subtitle: 'Basis Recommended Events. Tidak ada pilihan minimum yang diwajibkan.', wide: true });
}

async function savePreferences() {
  const form = document.querySelector('#preferences-form');
  if (!form) return;
  const fd = new FormData(form);
  try {
    await apiPost('update_preferences', {
      categories: formArr(fd, 'categories'),
      audiences: formArr(fd, 'audiences'),
      objectives: formArr(fd, 'objectives'),
      locations: formArr(fd, 'locations')
    });
    closeModal();
    render();
    toast('Sponsorship Preferences disimpan. Rekomendasi akan mengikuti perubahan.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function settingsPage() {
  const a = state.user;
  const demoPanel = a.isDemo ? `<section class="card pad"><h3>Demo Verification Controls</h3><p class="muted small">Gunakan kontrol ini atau masuk ke Admin Panel untuk menguji pembatasan Explore-only dan Full Access.</p><div class="stack mt-22"><button class="btn btn-secondary" data-action="simulate-status" data-status="VERIFIED">${icon('shield-check')} Set Verified</button><button class="btn btn-outline" data-action="simulate-status" data-status="PENDING">${icon('clock')} Set Pending</button><button class="btn btn-danger" data-action="simulate-status" data-status="REJECTED">${icon('alert-circle')} Set Rejected</button></div><div class="divider"></div><a class="btn btn-outline w-full" href="switch_role.html?role=admin">Buka Panel Verifikasi Admin</a></section>` : `<section class="card pad"><h3>Access Overview</h3><div class="feature-list mt-14"><div>${icon('check-circle')}<div><strong>Pending / Rejected</strong>Dashboard terbatas, Search, Filter, dan Public Profile; tidak dapat Save atau mengirim pesan/proposal.</div></div><div>${icon('shield-check')}<div><strong>Verified</strong>Akses penuh untuk Save, Interest/Chat, Event management, Proposal PDF, dan respons sesuai role.</div></div><div>${icon('lock-keyhole')}<div><strong>Restricted Visibility</strong>Informasi detail perusahaan/EO hanya tampil jika kedua pihak sudah Verified.</div></div></div></section>`;

  return `${heading('Settings & Verification', 'Pengaturan akun, status verifikasi, serta batas akses sesuai role.')}
<div class="grid-2"><section class="card pad"><div class="space-between"><h3>Account Verification</h3>${statusBadge(a.status)}</div><div class="stepper mt-22"><div class="stepper-step complete"><span class="stepper-num">${icon('check', 'small')}</span><span>Account role selected: <strong>${esc(CONFIG[role].label)}</strong> (permanent)</span></div><div class="stepper-step ${a.emailVerified ? 'complete' : 'active'}"><span class="stepper-num">${a.emailVerified ? icon('check', 'small') : '2'}</span><span>Email verification ${a.emailVerified ? 'completed' : 'required'}</span></div><div class="stepper-step ${a.status === 'VERIFIED' ? 'complete' : 'active'}"><span class="stepper-num">${a.status === 'VERIFIED' ? icon('check', 'small') : '3'}</span><span>Admin account verification: ${esc(a.status)}</span></div></div><div class="divider"></div><div class="kv"><span>Account Type</span><span>${esc(CONFIG[role].label)}</span></div><div class="kv"><span>Account Email</span><span>${esc(a.email || 'Not provided')}</span></div><div class="kv"><span>Ordinary Submissions</span><span>${a.attempts} of 3</span></div>${a.status === 'REJECTED' ? `<div class="info-banner warning mt-22">${icon('alert-circle')}<div><strong>Rejected: ${esc(a.rejectionCategory || 'Other')}</strong><br>${esc(a.rejectionNote || 'Perbaiki data akun sebelum pengajuan ulang.')}</div></div>${a.attempts < 3 ? `<button class="btn btn-primary" data-action="resubmit-account">Edit/Correct Data & Submit Again</button>` : `<button class="btn btn-primary" data-action="request-review" ${a.reviewRequested ? 'disabled' : ''}>${a.reviewRequested ? 'Review Requested' : 'Request Review'}</button>`}` : ''}
${a.reviewRequested ? `<p class="note mt-14">Request Review tercatat. Tim Admin dapat meninjaunya melalui Panel Verifikasi Admin.</p>` : ''}</section>
${demoPanel}</div>
<div class="section-heading"><h2>Verification History</h2></div><div class="card">${arr(a.history).slice().reverse().map(x => `<div class="saved-row"><div class="row-main"><strong>${esc(x.status)}</strong><small>${esc(x.note || '')} · ${fmtStamp(x.at)}</small></div></div>`).join('')}</div>
${a.isDemo ? `<div class="section-heading"><h2>Reset Demo Data</h2></div><div class="card pad"><p class="muted small">Mengembalikan database demo di browser ke kondisi awal (menghapus proposal, kontrak, chat, save, dan akun uji tambahan).</p><button class="btn btn-danger" data-action="reset-demo">${icon('refresh-cw')} Reset All Demo Data</button></div>` : ''}`;
}

async function simulateStatus(status) {
  try {
    await apiPost('simulate_status', { status });
    render();
    toast('Status akun diubah menjadi ' + status + '.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function requestReview() {
  try {
    await apiPost('request_review');
    render();
    toast('Request Review tercatat untuk ditinjau Admin.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

async function accountResubmit() {
  try {
    await apiPost('resubmit_account');
    render();
    toast('Pengajuan ulang berhasil dikirim ke antrean Pending Admin.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}

function openModal(html, opts = {}) {
  const root = document.querySelector('#modal-root');
  if (!root) return;
  root.innerHTML = `<div class="modal-backdrop" role="presentation" data-action="backdrop"><section class="modal ${opts.wide ? 'wide' : ''}" role="dialog" aria-modal="true" aria-label="${esc(opts.title || 'Dialog')}"><div class="modal-header"><div><h2>${esc(opts.title || 'Details')}</h2>${opts.subtitle ? `<p>${esc(opts.subtitle)}</p>` : ''}</div><button class="icon-btn" aria-label="Close modal" data-action="close-modal">${icon('x')}</button></div><div class="modal-body">${html}</div></section></div>`;
  document.body.style.overflow = 'hidden';
  root.querySelector('input:not([type=checkbox]):not([type=hidden]),textarea,select')?.focus({ preventScroll: true });
}

function closeModal() {
  const root = document.querySelector('#modal-root');
  if (root) root.innerHTML = '';
  document.body.style.overflow = '';
}

function showDetail(kind, ident) {
  ui.detail = { kind, id: ident };
  ui.notificationsOpen = false;
  render();
  window.scrollTo(0, 0);
}

function navigateBack() {
  ui.detail = null;
  render();
  window.scrollTo(0, 0);
}

document.addEventListener('click', async e => {
  const link = e.target.closest('[data-nav]');
  if (link) {
    e.preventDefault();
    ui.detail = null;
    nav(link.dataset.nav);
    return;
  }
  const el = e.target.closest('[data-action]');
  if (!el) {
    if (ui.notificationsOpen && !e.target.closest('.notifications')) {
      ui.notificationsOpen = false;
      render();
    }
    return;
  }
  const action = el.dataset.action;
  const ident = el.dataset.id;

  if (action === 'backdrop') { if (e.target === el) closeModal(); return; }
  if (action === 'close-modal') { closeModal(); render(); return; }
  if (action === 'toggle-menu') { ui.mobileMenu = !ui.mobileMenu; render(); return; }
  if (action === 'close-menu') { ui.mobileMenu = false; render(); return; }
  if (action === 'notifications') { ui.notificationsOpen = !ui.notificationsOpen; render(); return; }
  if (action === 'mark-read') {
    try {
      await apiPost('mark_notifications_read');
      render();
    } catch (err) {
      toast(err.message, 'error');
    }
    return;
  }
  if (action === 'open-notification') {
    const n = arr(state.notifications).find(x => x.id === ident);
    if (!n) return;
    try { await apiPost('mark_notifications_read', { id: n.id }); } catch (err) {}
    ui.notificationsOpen = false;
    if (n.target === 'messages') {
      ui.selectedChatId = n.rid;
      ui.detail = null;
      nav('messages');
    } else if (n.target === 'proposals') {
      nav('proposals');
      if (n.rid) showDetail('proposal', n.rid);
    } else if (n.target === 'contracts') {
      nav('contracts');
      if (n.rid) showDetail('contract', n.rid);
    } else if (n.target === 'reviews') {
      nav('reviews');
    } else if (n.target === 'settings') {
      nav('settings');
    } else {
      render();
    }
    return;
  }
  if (action === 'reset-filters') { ui.filters = {}; ui.search = ''; render(); return; }
  if (action === 'back') { navigateBack(); return; }
  if (action === 'view-event') { showDetail('event', ident); return; }
  if (action === 'view-company') { showDetail('company', ident); return; }
  if (action === 'view-organizer') { showDetail('organizer', ident); return; }
  if (action === 'save-event' || action === 'save-company') { toggleSaved(ident); return; }
  if (action === 'interest') { const ev = eventById(ident); if (ev) startInterest(ev); return; }
  if (action === 'send-interest') { submitInterest(); return; }
  if (action === 'create-event') { if (requireVerified()) eventFormModal(null); return; }
  if (action === 'edit-event') {
    if (!requireVerified()) return;
    const ev = eventById(ident);
    if (ev && ev.eoId === myOrgId()) eventFormModal(ev);
    return;
  }
  if (action === 'submit-event') { submitEvent(el.dataset.mode); return; }
  if (action === 'event-tab') { ui.tab = el.dataset.tab; render(); return; }
  if (action === 'close-event') {
    if (!requireVerified()) return;
    const ev = eventById(ident);
    if (ev && ev.eoId === myOrgId() && ev.status === 'PUBLISHED') closeEventModal(ev);
    return;
  }
  if (action === 'confirm-close-event') { confirmCloseEvent(); return; }
  if (action === 'send-proposal') {
    if (!requireVerified()) return;
    const c = companyById(ident);
    if (c) sendProposalModal(c);
    return;
  }
  if (action === 'download-sample-pdf') { SponsortStore.downloadSamplePdf(); return; }
  if (action === 'submit-proposal') { submitProposal(); return; }
  if (action === 'view-proposal') { showDetail('proposal', ident); return; }
  if (action === 'open-pdf') {
    const p = state.proposals.find(x => x.id === ident);
    if (p) openPdf(p);
    return;
  }
  if (action === 'download-pdf') {
    const p = state.proposals.find(x => x.id === ident);
    if (p) downloadPdf(p);
    return;
  }
  if (action === 'accept-proposal') {
    if (!requireVerified()) return;
    const p = state.proposals.find(x => x.id === ident);
    if (p && p.companyId === myOrgId()) decisionModal(p, 'ACCEPTED');
    return;
  }
  if (action === 'reject-proposal') {
    if (!requireVerified()) return;
    const p = state.proposals.find(x => x.id === ident);
    if (p && p.companyId === myOrgId()) decisionModal(p, 'REJECTED');
    return;
  }
  if (action === 'confirm-decision') { confirmDecision(); return; }
  if (action === 'logo-approve' || action === 'logo-decline') {
    decideLogo(ident, action === 'logo-approve' ? 'APPROVED' : 'DECLINED');
    return;
  }
  if (action === 'open-proposal-chat') {
    const c = state.conversations.find(x => x.proposalId === ident);
    if (c) { ui.selectedChatId = c.id; ui.detail = null; nav('messages'); }
    return;
  }
  if (action === 'open-chat') { ui.selectedChatId = ident; ui.detail = null; nav('messages'); return; }
  if (action === 'view-contract') { ui.page = 'contracts'; location.hash = 'contracts'; showDetail('contract', ident); return; }
  if (action === 'create-contract-modal') {
    if (!requireVerified()) return;
    const p = state.proposals.find(x => x.id === ident);
    if (p) createContractModal(p);
    return;
  }
  if (action === 'submit-create-contract') { submitCreateContract(); return; }
  if (action === 'sign-contract') { signContract(ident); return; }
  if (action === 'fund-escrow') { fundEscrow(ident); return; }
  if (action === 'open-milestone-modal') {
    if (!requireVerified()) return;
    submitMilestoneModal(ident, el.dataset.index);
    return;
  }
  if (action === 'submit-milestone-proof') { submitMilestoneProof(); return; }
  if (action === 'release-milestone') { releaseMilestone(ident, el.dataset.index); return; }
  if (action === 'pick-star') {
    const val = Number(el.dataset.star || 5);
    const inp = document.getElementById('rev-rating-input');
    if (inp) inp.value = String(val);
    document.querySelectorAll('#star-picker .star-btn').forEach(btn => {
      btn.classList.toggle('active', Number(btn.dataset.star) <= val);
    });
    return;
  }
  if (action === 'edit-profile') { editProfileModal(); return; }
  if (action === 'save-profile') { saveProfile(); return; }
  if (action === 'edit-preferences') { preferencesModal(); return; }
  if (action === 'save-preferences') { savePreferences(); return; }
  if (action === 'simulate-status') { simulateStatus(el.dataset.status); return; }
  if (action === 'request-review') { requestReview(); return; }
  if (action === 'resubmit-account') { accountResubmit(); return; }
  if (action === 'reset-demo') {
    if (!confirm('Reset seluruh data demo di server? Proposal, Saved, Chat, dan akun uji tambahan akan dihapus.')) return;
    try {
      await apiPost('reset_demo');
      ui.detail = null;
      ui.filters = {};
      ui.search = '';
      ui.selectedChatId = '';
      render();
      toast('Data demo dikembalikan ke kondisi awal.', 'success');
    } catch (err) {
      toast(err.message, 'error');
    }
  }
});

document.addEventListener('submit', e => {
  const f = e.target;
  if (!f.matches('[data-form]')) return;
  e.preventDefault();
  if (f.dataset.form === 'discovery-filter') {
    const fd = new FormData(f);
    ui.search = formValue(fd, 'query');
    ui.filters = {};
    for (const [key, val] of fd.entries()) {
      if (key !== 'query' && clean(val)) ui.filters[key] = clean(val);
    }
    render();
    return;
  }
  if (f.dataset.form === 'send-chat') {
    sendChat(f);
    return;
  }
  if (f.dataset.form === 'submit-review') {
    submitReviewForm(f);
  }
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    if (document.querySelector('.modal')) {
      closeModal();
      render();
    } else if (ui.notificationsOpen) {
      ui.notificationsOpen = false;
      render();
    }
  }
  if (e.key === 'Enter' && e.target.matches('#chat-text') && !e.shiftKey) {
    e.preventDefault();
    e.target.closest('form')?.requestSubmit();
  }
});

window.addEventListener('hashchange', () => {
  const target = decodeURIComponent(location.hash.slice(1));
  if (target && validPages.has(target) && target !== ui.page) {
    ui.page = target;
    ui.detail = null;
    render();
  }
});

// Sync live updates across tabs/roles via SponsortStore without interrupting active modals or typing
SponsortStore.subscribe(() => {
  const nextState = SponsortStore.getScopedState();
  if (!nextState) {
    window.location.href = 'login.html';
    return;
  }
  if (nextState.updatedAt === state.updatedAt) return;
  state = nextState;

  const modalActive = !!document.querySelector('.modal');
  const focusedTag = document.activeElement?.tagName;
  const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(focusedTag);
  if (!modalActive && !typing) {
    render();
  } else {
    const bell = document.getElementById('notif-bell-btn');
    if (bell) {
      const unread = arr(state.notifications).filter(x => !x.read).length;
      bell.innerHTML = icon('bell') + (unread ? '<span class="notif-dot"></span>' : '');
    }
  }
});

render();
})();
