/*
 * SPONSORT UNIFIED STORE
 * Client-side relational persistence (localStorage + IndexedDB for real PDFs + BroadcastChannel sync).
 * Works seamlessly on static hosting (Vercel) and local servers.
 */
(() => {
  'use strict';

  const DB_KEY = 'sponsort:unified:v3';
  const SESSION_KEY = 'sponsort:session_user:v3';
  const REG_KEY = 'sponsort:pending_reg:v3';
  const IDB_NAME = 'sponsort_pdfs_v3';
  const IDB_STORE = 'pdfs';
  const CHANNEL_NAME = 'sponsort_v3_sync';
  const SAMPLE_PDF_NAME = 'sample-proposal-sponsort.pdf';
  const DEMO_PASSWORD_HASH = 'ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f';

  const bc = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel(CHANNEL_NAME) : null;

  const isoNow = () => new Date().toISOString();
  const genId = (prefix = 'id') => prefix + '-' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36).slice(-2);
  const cleanStr = (v, maxLen = 4000) => String(v ?? '').trim().slice(0, maxLen);
  const cleanArr = (v) => {
    if (!Array.isArray(v)) return [];
    const seen = new Set();
    const out = [];
    for (const item of v) {
      const s = String(item ?? '').trim();
      if (s && !seen.has(s)) {
        seen.add(s);
        out.push(s);
      }
    }
    return out;
  };

  async function hashPassword(plain) {
    const str = String(plain ?? '');
    if (window.crypto && window.crypto.subtle) {
      const buf = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(str));
      return Array.from(new Uint8Array(buf)).map(b => b.toString(16).padStart(2, '0')).join('');
    }
    let h = 2166136261;
    for (let i = 0; i < str.length; i++) {
      h ^= str.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return 'fnv-' + (h >>> 0).toString(16);
  }

  function generateSamplePdfBlob() {
    const lines = [
      'BT',
      '/F1 18 Tf',
      '56 760 Td',
      '(SPONSORT - SAMPLE SPONSORSHIP PROPOSAL) Tj',
      '/F1 11 Tf',
      '0 -28 Td',
      '(Dokumen contoh ini dapat digunakan untuk menguji alur unggah PDF nyata.) Tj',
      '0 -24 Td',
      '(Event: Nusantara Creative Summit 2026) Tj',
      '0 -18 Td',
      '(Penyelenggara: Northstar Collective) Tj',
      '0 -18 Td',
      '(Lokasi & Tanggal: Jakarta | 19 Desember 2026) Tj',
      '0 -18 Td',
      '(Target Pendanaan: IDR 85.000.000) Tj',
      '0 -28 Td',
      '(Ringkasan Paket & Manfaat Sponsor:) Tj',
      '0 -18 Td',
      '(1. Penempatan logo utama di panggung, backdrop, dan materi publikasi.) Tj',
      '0 -18 Td',
      '(2. Booth aktivasi eksklusif dan interaksi langsung bersama peserta.) Tj',
      '0 -18 Td',
      '(3. Pelaporan dampak dan dokumentasi resmi pasca acara.) Tj',
      'ET'
    ].join('\n');

    const objects = {
      1: '1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n',
      2: '2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n',
      3: '3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n',
      4: '4 0 obj\n<< /Length ' + lines.length + ' >>\nstream\n' + lines + '\nendstream\nendobj\n',
      5: '5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n'
    };

    let pdf = '%PDF-1.4\n';
    const offsets = { 0: 0 };
    for (let i = 1; i <= 5; i++) {
      offsets[i] = pdf.length;
      pdf += objects[i];
    }
    const xrefOffset = pdf.length;
    pdf += 'xref\n0 6\n0000000000 65535 f \n';
    for (let i = 1; i <= 5; i++) {
      pdf += String(offsets[i]).padStart(10, '0') + ' 00000 n \n';
    }
    pdf += 'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + xrefOffset + '\n%%EOF\n';
    return new Blob([pdf], { type: 'application/pdf' });
  }

  function openIdb() {
    return new Promise((resolve, reject) => {
      if (!window.indexedDB) {
        reject(new Error('IndexedDB tidak tersedia.'));
        return;
      }
      const req = indexedDB.open(IDB_NAME, 1);
      req.onupgradeneeded = () => {
        const db = req.result;
        if (!db.objectStoreNames.contains(IDB_STORE)) {
          db.createObjectStore(IDB_STORE, { keyPath: 'id' });
        }
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
  }

  async function savePdfBlob(id, filename, blob) {
    const db = await openIdb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(IDB_STORE, 'readwrite');
      tx.objectStore(IDB_STORE).put({ id, filename, blob, size: blob.size, savedAt: isoNow() });
      tx.oncomplete = () => { db.close(); resolve(); };
      tx.onerror = () => { db.close(); reject(tx.error); };
    });
  }

  async function getPdfRecord(id) {
    try {
      const db = await openIdb();
      return await new Promise((resolve, reject) => {
        const tx = db.transaction(IDB_STORE, 'readonly');
        const req = tx.objectStore(IDB_STORE).get(id);
        req.onsuccess = () => { db.close(); resolve(req.result || null); };
        req.onerror = () => { db.close(); reject(req.error); };
      });
    } catch (err) {
      return null;
    }
  }

  async function clearUserPdfs() {
    try {
      const db = await openIdb();
      await new Promise((resolve) => {
        const tx = db.transaction(IDB_STORE, 'readwrite');
        tx.objectStore(IDB_STORE).clear();
        tx.oncomplete = () => { db.close(); resolve(); };
        tx.onerror = () => { db.close(); resolve(); };
      });
    } catch (err) {}
  }

  function defaultData() {
    const now = isoNow();
    return {
      users: [
        {
          id: 'usr-eo-demo',
          email: 'eo@northstar.id',
          passwordHash: DEMO_PASSWORD_HASH,
          role: 'eo',
          orgId: 'eo-demo',
          name: 'Northstar Collective',
          status: 'VERIFIED',
          emailVerified: true,
          attempts: 1,
          rejectionCategory: '',
          rejectionNote: '',
          reviewRequested: false,
          history: [{ status: 'VERIFIED', at: now, note: 'Akun demo EO terverifikasi.' }],
          createdAt: now
        },
        {
          id: 'usr-cmp-demo',
          email: 'company@verdant.id',
          passwordHash: DEMO_PASSWORD_HASH,
          role: 'company',
          orgId: 'cmp-verdant',
          name: 'Verdant Labs',
          status: 'VERIFIED',
          emailVerified: true,
          attempts: 1,
          rejectionCategory: '',
          rejectionNote: '',
          reviewRequested: false,
          history: [{ status: 'VERIFIED', at: now, note: 'Akun demo Company terverifikasi.' }],
          createdAt: now
        },
        {
          id: 'usr-admin',
          email: 'admin@sponsort.id',
          passwordHash: DEMO_PASSWORD_HASH,
          role: 'admin',
          orgId: null,
          name: 'Tim Verifikasi SponSort',
          status: 'VERIFIED',
          emailVerified: true,
          attempts: 1,
          rejectionCategory: '',
          rejectionNote: '',
          reviewRequested: false,
          history: [{ status: 'VERIFIED', at: now, note: 'Admin verifikasi aktif.' }],
          createdAt: now
        },
        {
          id: 'usr-cmp-soluna',
          email: 'brand@solunafoods.id',
          passwordHash: DEMO_PASSWORD_HASH,
          role: 'company',
          orgId: 'cmp-soluna',
          name: 'Soluna Foods',
          status: 'PENDING',
          emailVerified: true,
          attempts: 1,
          rejectionCategory: '',
          rejectionNote: '',
          reviewRequested: false,
          history: [{ status: 'PENDING', at: now, note: 'Pendaftaran selesai; menunggu review Admin.' }],
          createdAt: now
        }
      ],
      organizers: [
        {
          id: 'eo-demo',
          name: 'Northstar Collective',
          type: 'Creative Community',
          description: 'Komunitas kreatif yang menghadirkan event edukasi, inovasi, dan kolaborasi bagi generasi muda.',
          location: 'Jakarta',
          website: 'https://northstar.example.id',
          social: '@northstar.id',
          email: 'partnership@northstar.id',
          phone: '021-5550192',
          pic: 'Tim Partnership',
          status: 'VERIFIED',
          color: 'blue',
          categories: ['Seminar', 'Workshop'],
          audiences: ['Mahasiswa', 'Profesional']
        },
        {
          id: 'eo-pixel',
          name: 'PixelForge Community',
          type: 'Technology Community',
          description: 'Penyelenggara program teknologi dan kompetisi kreatif.',
          location: 'Bandung',
          website: 'https://pixelforge.example.id',
          social: '@pixelforge.id',
          email: 'hello@pixelforge.id',
          phone: '',
          pic: 'Divisi Kemitraan',
          status: 'VERIFIED',
          color: 'purple',
          categories: ['Competition', 'Workshop'],
          audiences: ['Mahasiswa', 'Profesional']
        },
        {
          id: 'eo-civic',
          name: 'Civic Makers',
          type: 'Community Organizer',
          description: 'Komunitas penggerak kegiatan sosial dan berkelanjutan.',
          location: 'Yogyakarta',
          website: 'https://civicmakers.example.id',
          social: '@civicmakers.id',
          email: 'program@civicmakers.id',
          phone: '',
          pic: 'Program Lead',
          status: 'VERIFIED',
          color: 'green',
          categories: ['Community Event'],
          audiences: ['Komunitas', 'Mahasiswa']
        }
      ],
      companies: [
        {
          id: 'cmp-verdant',
          name: 'Verdant Labs',
          industry: 'Sustainability',
          description: 'Brand yang mengembangkan produk dan inisiatif berkelanjutan, serta terbuka pada kolaborasi edukasi dan komunitas.',
          location: 'Jakarta',
          website: 'https://verdant.example.id',
          social: '@verdantlabs.id',
          email: 'partnerships@verdant.id',
          phone: '021-5550844',
          pic: 'Partnership Team',
          status: 'VERIFIED',
          color: 'green',
          preferences: {
            categories: ['Seminar', 'Community Event', 'Workshop'],
            audiences: ['Mahasiswa', 'Komunitas'],
            objectives: ['Brand Awareness', 'CSR/TJSL', 'Community Engagement'],
            locations: ['Jakarta', 'Bandung']
          }
        },
        {
          id: 'cmp-aurora',
          name: 'Aurora Creative Group',
          industry: 'Lifestyle',
          description: 'Mendukung kegiatan seni, kultur, komunitas, dan aktivasi brand yang memiliki dampak positif.',
          location: 'Jakarta',
          website: 'https://aurora.example.id',
          social: '@auroracreative.id',
          email: 'hello@aurora.id',
          phone: '',
          pic: 'Brand Partnership',
          status: 'VERIFIED',
          color: 'purple',
          preferences: {
            categories: ['Festival', 'Exhibition'],
            audiences: ['Mahasiswa', 'Umum'],
            objectives: ['Brand Awareness'],
            locations: ['Jakarta', 'Bali']
          }
        },
        {
          id: 'cmp-orbit',
          name: 'Orbit Digital',
          industry: 'Technology',
          description: 'Perusahaan teknologi dengan fokus pada inovasi, talenta digital, dan pengembangan ekosistem startup.',
          location: 'Bandung',
          website: 'https://orbitdigital.example.id',
          social: '@orbitdigital.id',
          email: 'collab@orbit.id',
          phone: '',
          pic: 'Community Relations',
          status: 'VERIFIED',
          color: 'blue',
          preferences: {
            categories: ['Competition', 'Workshop', 'Seminar'],
            audiences: ['Mahasiswa', 'Profesional'],
            objectives: ['Lead Generation', 'Community Engagement'],
            locations: ['Bandung', 'Jakarta']
          }
        },
        {
          id: 'cmp-soluna',
          name: 'Soluna Foods',
          industry: 'FMCG',
          description: 'Brand consumer goods yang mengutamakan gaya hidup aktif dan keterlibatan komunitas.',
          location: 'Surabaya',
          website: '',
          social: '',
          email: 'brand@solunafoods.id',
          phone: '',
          pic: 'Marketing Team',
          status: 'PENDING',
          color: 'orange',
          preferences: {
            categories: ['Festival'],
            audiences: ['Keluarga'],
            objectives: ['Product Activation'],
            locations: ['Surabaya']
          }
        }
      ],
      events: [
        {
          id: 'evt-summit',
          eoId: 'eo-demo',
          name: 'Nusantara Creative Summit',
          category: 'Seminar',
          date: '2026-12-19',
          location: 'Jakarta',
          description: 'Forum inspiratif yang menghubungkan mahasiswa, kreator, pemimpin industri, dan pelaku inovasi untuk berbagi ide dan membuka peluang kolaborasi.',
          audiences: ['Mahasiswa', 'Profesional'],
          fundingTarget: 85000000,
          sponsorInfo: 'Brand exposure, booth activation, community networking, dan media partner.',
          objectives: ['Brand Awareness', 'Community Engagement'],
          status: 'PUBLISHED',
          createdAt: '2026-10-10T05:00:00Z',
          color: 'blue',
          closeReason: ''
        },
        {
          id: 'evt-workshop',
          eoId: 'eo-demo',
          name: 'Future Skills Bootcamp',
          category: 'Workshop',
          date: '2027-01-17',
          location: 'Bandung',
          description: 'Pelatihan intensif untuk mahasiswa mengenai teknologi, komunikasi, dan kesiapan karier.',
          audiences: ['Mahasiswa'],
          fundingTarget: 35000000,
          sponsorInfo: 'Brand visibility dan sesi product showcase.',
          objectives: ['CSR/TJSL', 'Brand Awareness'],
          status: 'DRAFT',
          createdAt: '2026-10-10T05:00:00Z',
          color: 'teal',
          closeReason: ''
        },
        {
          id: 'evt-hackathon',
          eoId: 'eo-pixel',
          name: 'Hack the Future 2027',
          category: 'Competition',
          date: '2027-02-06',
          location: 'Bandung',
          description: 'Kompetisi inovasi produk digital antar mahasiswa dan developer muda, menghadirkan mentorship dan presentasi solusi.',
          audiences: ['Mahasiswa', 'Profesional'],
          fundingTarget: 120000000,
          sponsorInfo: 'Product activation dan rekrutmen talenta.',
          objectives: ['Lead Generation', 'Community Engagement'],
          status: 'PUBLISHED',
          createdAt: '2026-10-08T05:00:00Z',
          color: 'purple',
          closeReason: ''
        },
        {
          id: 'evt-earth',
          eoId: 'eo-civic',
          name: 'Green City Movement',
          category: 'Community Event',
          date: '2027-03-07',
          location: 'Yogyakarta',
          description: 'Gerakan kolaboratif komunitas untuk edukasi lingkungan, aksi hijau, dan pengembangan kota berkelanjutan.',
          audiences: ['Komunitas', 'Mahasiswa'],
          fundingTarget: 55000000,
          sponsorInfo: 'Community involvement dan program CSR.',
          objectives: ['CSR/TJSL', 'Community Engagement'],
          status: 'PUBLISHED',
          createdAt: '2026-10-05T05:00:00Z',
          color: 'teal',
          closeReason: ''
        },
        {
          id: 'evt-festival',
          eoId: 'eo-pixel',
          name: 'Culture Forward Festival',
          category: 'Festival',
          date: '2027-04-14',
          location: 'Jakarta',
          description: 'Festival komunitas dengan kolaborasi seni, musik, desain, dan brand activation.',
          audiences: ['Mahasiswa', 'Umum'],
          fundingTarget: 175000000,
          sponsorInfo: 'Booth brand, activation, dan social exposure.',
          objectives: ['Brand Awareness', 'Product Activation'],
          status: 'PUBLISHED',
          createdAt: '2026-10-06T05:00:00Z',
          color: 'orange',
          closeReason: ''
        }
      ],
      saves: {
        'eo-demo': [],
        'cmp-verdant': []
      },
      proposals: [
        {
          id: 'prop-seed-1',
          eoId: 'eo-demo',
          companyId: 'cmp-aurora',
          eventId: 'evt-summit',
          filename: 'Nusantara-Creative-Summit-Proposal.pdf',
          fileSize: 1203,
          isSamplePdf: true,
          sentAt: '2026-12-01T09:00:00Z',
          status: 'ACCEPTED',
          viewedAt: '2026-12-01T11:30:00Z',
          decisionHistory: [
            { status: 'NEW', at: '2026-12-01T09:00:00Z', reason: 'Proposal PDF dikirim oleh EO' },
            { status: 'IN_REVIEW', at: '2026-12-01T11:30:00Z', reason: 'Proposal PDF opened by Company' },
            { status: 'ACCEPTED', at: '2026-12-02T14:00:00Z', reason: 'Aligns with company goals — Kolaborasi panggung kreatif & aktivasi brand' }
          ],
          decision: {
            status: 'ACCEPTED',
            category: 'Aligns with company goals',
            note: 'Kolaborasi panggung kreatif & aktivasi brand',
            at: '2026-12-02T14:00:00Z'
          }
        },
        {
          id: 'prop-seed-2',
          eoId: 'eo-civic',
          companyId: 'cmp-verdant',
          eventId: 'evt-earth',
          filename: 'Green-City-Movement-Proposal.pdf',
          fileSize: 1203,
          isSamplePdf: true,
          sentAt: '2026-12-02T08:00:00Z',
          status: 'ACCEPTED',
          viewedAt: '2026-12-02T10:15:00Z',
          decisionHistory: [
            { status: 'NEW', at: '2026-12-02T08:00:00Z', reason: 'Proposal PDF dikirim oleh EO' },
            { status: 'IN_REVIEW', at: '2026-12-02T10:15:00Z', reason: 'Proposal PDF opened by Company' },
            { status: 'ACCEPTED', at: '2026-12-03T09:00:00Z', reason: 'Relevant to CSR program — Mendukung gerakan lingkungan komunitas' }
          ],
          decision: {
            status: 'ACCEPTED',
            category: 'Relevant to CSR program',
            note: 'Mendukung gerakan lingkungan komunitas',
            at: '2026-12-03T09:00:00Z'
          }
        }
      ],
      conversations: [],
      notifications: [],
      permissions: [
        {
          id: 'perm-seed-1',
          eoId: 'eo-demo',
          companyId: 'cmp-aurora',
          proposalId: 'prop-seed-1',
          status: 'APPROVED',
          requestedAt: '2026-12-02T14:00:00Z',
          decidedAt: '2026-12-02T16:00:00Z'
        },
        {
          id: 'perm-seed-2',
          eoId: 'eo-civic',
          companyId: 'cmp-verdant',
          proposalId: 'prop-seed-2',
          status: 'APPROVED',
          requestedAt: '2026-12-03T09:00:00Z',
          decidedAt: '2026-12-03T10:30:00Z'
        }
      ],
      contracts: [
        {
          id: 'ctr-seed-1',
          proposalId: 'prop-seed-1',
          eoId: 'eo-demo',
          companyId: 'cmp-aurora',
          eventId: 'evt-summit',
          contractNumber: 'SPONSORT/MOU/2026/12-001',
          agreedAmount: 85000000,
          benefits: [
            'Logo utama pada Main Stage Backdrop & LED Screen',
            'Area Booth Aktivasi 4x4 Meter di Zona Utama',
            'Penyebutan Ad-libs MC minimal 6x selama acara',
            'Kolaborasi publikasi Instagram & TikTok resmi acara'
          ],
          eoSigned: true,
          eoSignedAt: '2026-12-02T15:00:00Z',
          companySigned: true,
          companySignedAt: '2026-12-02T15:20:00Z',
          escrowStatus: 'FUNDED',
          fundedAt: '2026-12-03T08:00:00Z',
          createdAt: '2026-12-02T14:30:00Z',
          milestones: [
            {
              index: 1,
              title: 'Milestone 1: Publikasi Media & Branding Awal',
              percentage: 30,
              amount: 25500000,
              status: 'RELEASED',
              proofNotes: 'Logo Aurora Creative Group tayang di seluruh materi publikasi pra-acara.',
              proofUrl: 'https://sponsort.example.id/proof/aurora-m1-branding.pdf',
              submittedAt: '2026-12-03T11:00:00Z',
              releasedAt: '2026-12-03T14:00:00Z'
            },
            {
              index: 2,
              title: 'Milestone 2: Pelaksanaan Hari-H & Aktivasi Booth',
              percentage: 50,
              amount: 42500000,
              status: 'SUBMITTED',
              proofNotes: 'Dokumentasi booth 4x4m, sesi ad-libs MC, dan daftar hadir peserta terlampir.',
              proofUrl: 'https://sponsort.example.id/proof/aurora-m2-eventday.pdf',
              submittedAt: '2026-12-04T16:00:00Z',
              releasedAt: null
            },
            {
              index: 3,
              title: 'Milestone 3: Laporan Akhir (LPJ) & Audit Dampak',
              percentage: 20,
              amount: 17000000,
              status: 'LOCKED',
              proofNotes: '',
              proofUrl: '',
              submittedAt: null,
              releasedAt: null
            }
          ]
        },
        {
          id: 'ctr-seed-2',
          proposalId: 'prop-seed-2',
          eoId: 'eo-civic',
          companyId: 'cmp-verdant',
          eventId: 'evt-earth',
          contractNumber: 'SPONSORT/MOU/2026/12-002',
          agreedAmount: 55000000,
          benefits: [
            'Co-branding program CSR Green City Movement',
            'Booth edukasi produk berkelanjutan di area komunitas',
            'Laporan dampak sosial & dokumentasi resmi pasca acara'
          ],
          eoSigned: true,
          eoSignedAt: '2026-12-03T10:00:00Z',
          companySigned: true,
          companySignedAt: '2026-12-03T10:25:00Z',
          escrowStatus: 'FUNDED',
          fundedAt: '2026-12-03T12:00:00Z',
          createdAt: '2026-12-03T09:40:00Z',
          milestones: [
            {
              index: 1,
              title: 'Milestone 1: Publikasi Media & Branding Awal',
              percentage: 30,
              amount: 16500000,
              status: 'RELEASED',
              proofNotes: 'Publikasi media sosial dan banner kampanye Green City telah aktif.',
              proofUrl: 'https://sponsort.example.id/proof/verdant-m1.pdf',
              submittedAt: '2026-12-03T15:00:00Z',
              releasedAt: '2026-12-03T17:00:00Z'
            },
            {
              index: 2,
              title: 'Milestone 2: Pelaksanaan Hari-H & Aktivasi Booth',
              percentage: 50,
              amount: 27500000,
              status: 'SUBMITTED',
              proofNotes: 'Aktivasi komunitas di Yogyakarta berjalan lancar dengan 1.200+ peserta aktif.',
              proofUrl: 'https://sponsort.example.id/proof/verdant-m2-aktivasi.pdf',
              submittedAt: '2026-12-04T15:30:00Z',
              releasedAt: null
            },
            {
              index: 3,
              title: 'Milestone 3: Laporan Akhir (LPJ) & Audit Dampak',
              percentage: 20,
              amount: 11000000,
              status: 'LOCKED',
              proofNotes: '',
              proofUrl: '',
              submittedAt: null,
              releasedAt: null
            }
          ]
        }
      ],
      reviews: [
        {
          id: 'rev-seed-1',
          contractId: 'ctr-seed-1',
          fromOrgId: 'cmp-aurora',
          fromRole: 'company',
          toOrgId: 'eo-demo',
          toRole: 'eo',
          rating: 5,
          tags: ['Tepat Waktu', 'Eksekusi Branding Prima', 'Komunikasi Responsif'],
          comment: 'Tim Northstar Collective sangat terstruktur dalam menyiapkan materi publikasi dan dokumentasi milestone.',
          createdAt: '2026-12-04T09:00:00Z'
        },
        {
          id: 'rev-seed-2',
          contractId: 'ctr-seed-2',
          fromOrgId: 'eo-civic',
          fromRole: 'eo',
          toOrgId: 'cmp-verdant',
          toRole: 'company',
          rating: 5,
          tags: ['Pencairan Escrow Cepat', 'Komunikasi Jelas', 'Partner Kooperatif'],
          comment: 'Verdant Labs memproses pendanaan escrow dan verifikasi milestone pertama dengan sangat cepat.',
          createdAt: '2026-12-04T10:30:00Z'
        }
      ],
      updatedAt: now
    };
  }

  function autoCloseEvents(db) {
    let changed = false;
    const todayEnd = Date.now();
    for (const ev of db.events || []) {
      if (ev.status === 'PUBLISHED' && ev.date) {
        const ts = Date.parse(ev.date + 'T23:59:59');
        if (!Number.isNaN(ts) && ts < todayEnd) {
          ev.status = 'CLOSED';
          ev.closeReason = 'Automatic close after Event Date';
          ev.closeSource = 'AUTO';
          changed = true;
        }
      }
    }
    return changed;
  }

  function readDb() {
    try {
      const raw = localStorage.getItem(DB_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.users && parsed.organizers && parsed.companies && parsed.events && parsed.contracts && parsed.reviews) {
          if (autoCloseEvents(parsed)) {
            writeDb(parsed);
          }
          return parsed;
        }
      }
    } catch (err) {}
    const fresh = defaultData();
    writeDb(fresh);
    return fresh;
  }

  function writeDb(db) {
    db.updatedAt = isoNow();
    localStorage.setItem(DB_KEY, JSON.stringify(db));
    if (bc) {
      try { bc.postMessage({ type: 'db_updated', updatedAt: db.updatedAt }); } catch (err) {}
    }
  }

  function findUserById(db, userId) {
    return (db.users || []).find(u => u.id === userId) || null;
  }

  function findUserByEmail(db, email) {
    const needle = String(email ?? '').trim().toLowerCase();
    return (db.users || []).find(u => String(u.email || '').toLowerCase() === needle) || null;
  }

  function findOrgName(db, type, orgId) {
    const list = type === 'eo' ? db.organizers : db.companies;
    return (list || []).find(x => x.id === orgId)?.name || (type === 'eo' ? 'Event Organizer' : 'Company');
  }

  function findEventName(db, eventId) {
    return (db.events || []).find(x => x.id === eventId)?.name || 'Event';
  }

  function pushNotify(db, recipientOrgId, title, body, target = '', rid = '') {
    if (!recipientOrgId) return;
    db.notifications.unshift({
      id: genId('not'),
      recipientOrgId,
      title,
      body,
      target,
      rid,
      read: false,
      createdAt: isoNow()
    });
  }

  function isDemoAccount(user) {
    return ['usr-eo-demo', 'usr-cmp-demo', 'usr-admin'].includes(user?.id);
  }

  function safeUserPayload(user) {
    return {
      id: user.id,
      email: user.email,
      role: user.role,
      orgId: user.orgId,
      name: user.name,
      status: user.status,
      emailVerified: !!user.emailVerified,
      attempts: Number(user.attempts || 1),
      rejectionCategory: user.rejectionCategory || '',
      rejectionNote: user.rejectionNote || '',
      reviewRequested: !!user.reviewRequested,
      history: user.history || [],
      isDemo: isDemoAccount(user)
    };
  }

  function workspaceUrl(role) {
    if (role === 'eo') return 'eo.html';
    if (role === 'company') return 'company.html';
    if (role === 'admin') return 'admin-verification.html';
    return 'login.html';
  }

  function getCurrentUser() {
    const uid = localStorage.getItem(SESSION_KEY);
    if (!uid) return null;
    const db = readDb();
    const user = findUserById(db, uid);
    if (!user) {
      localStorage.removeItem(SESSION_KEY);
      return null;
    }
    return user;
  }

  function setSessionUser(userId) {
    localStorage.setItem(SESSION_KEY, userId);
  }

  function logout() {
    localStorage.removeItem(SESSION_KEY);
    sessionStorage.removeItem(REG_KEY);
  }

  function requireAuth(allowedRoles = null) {
    const user = getCurrentUser();
    if (!user) {
      const page = location.pathname.split('/').pop() || 'index.html';
      const next = page + location.search;
      location.replace('login.html?next=' + encodeURIComponent(next));
      return null;
    }
    if (Array.isArray(allowedRoles) && !allowedRoles.includes(user.role)) {
      location.replace(workspaceUrl(user.role));
      return null;
    }
    return user;
  }

  async function login(email, password) {
    const db = readDb();
    const user = findUserByEmail(db, email);
    if (!user) {
      throw new Error('Email atau password tidak sesuai.');
    }
    const h = await hashPassword(password);
    if (h !== user.passwordHash) {
      throw new Error('Email atau password tidak sesuai.');
    }
    setSessionUser(user.id);
    return safeUserPayload(user);
  }

  function loginDemoRole(role) {
    const map = { eo: 'usr-eo-demo', company: 'usr-cmp-demo', admin: 'usr-admin' };
    const targetId = map[role];
    if (!targetId) throw new Error('Peran demo tidak valid.');
    const db = readDb();
    const user = findUserById(db, targetId);
    if (!user) throw new Error('Akun demo tidak ditemukan.');
    setSessionUser(user.id);
    return safeUserPayload(user);
  }

  function sanitizeNextUrl(next) {
    const s = String(next || '').trim();
    if (!s || s.includes('://') || s.startsWith('//')) return '';
    if (!/^[a-zA-Z0-9_\-\.?=&%#]+$/.test(s)) return '';
    return s;
  }

  function getPendingReg() {
    try {
      return JSON.parse(sessionStorage.getItem(REG_KEY) || 'null');
    } catch (err) {
      return null;
    }
  }

  function clearPendingReg() {
    sessionStorage.removeItem(REG_KEY);
  }

  async function startRegistration({ role, name, locationName, email, password }) {
    const cleanRole = role === 'company' ? 'company' : 'eo';
    const cleanName = cleanStr(name, 120);
    const cleanEmail = cleanStr(email, 160).toLowerCase();
    const cleanLoc = cleanStr(locationName, 60) || 'Jakarta';
    if (!cleanName || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail) || String(password || '').length < 8) {
      throw new Error('Lengkapi nama organisasi/perusahaan, email valid, dan password minimal 8 karakter.');
    }
    const db = readDb();
    if (findUserByEmail(db, cleanEmail)) {
      throw new Error('Email ini sudah terdaftar. Silakan masuk melalui halaman Login atau gunakan email lain.');
    }
    const otp = String(Math.floor(100000 + Math.random() * 900000));
    const passwordHash = await hashPassword(password);
    const pending = {
      role: cleanRole,
      name: cleanName,
      email: cleanEmail,
      location: cleanLoc,
      passwordHash,
      otp,
      createdAt: isoNow()
    };
    sessionStorage.setItem(REG_KEY, JSON.stringify(pending));
    return pending;
  }

  function resendOtp() {
    const pending = getPendingReg();
    if (!pending) throw new Error('Sesi pendaftaran tidak ditemukan.');
    pending.otp = String(Math.floor(100000 + Math.random() * 900000));
    sessionStorage.setItem(REG_KEY, JSON.stringify(pending));
    return pending;
  }

  function verifyOtpAndCreateAccount(otpInput) {
    const pending = getPendingReg();
    if (!pending) throw new Error('Sesi pendaftaran tidak ditemukan. Silakan isi formulir kembali.');
    if (String(otpInput || '').trim() !== pending.otp) {
      throw new Error('Kode OTP tidak sesuai. Periksa 6 digit kode verifikasi yang ditampilkan.');
    }
    const db = readDb();
    if (findUserByEmail(db, pending.email)) {
      clearPendingReg();
      throw new Error('Email sudah terdaftar. Silakan masuk melalui halaman Login.');
    }
    const userId = genId('usr');
    const orgId = genId(pending.role === 'company' ? 'cmp' : 'eo');
    const now = isoNow();
    const colors = ['blue', 'green', 'purple', 'orange'];
    const color = colors[Math.floor(Math.random() * colors.length)];

    const newUser = {
      id: userId,
      email: pending.email,
      passwordHash: pending.passwordHash,
      role: pending.role,
      orgId,
      name: pending.name,
      status: 'PENDING',
      emailVerified: true,
      attempts: 1,
      rejectionCategory: '',
      rejectionNote: '',
      reviewRequested: false,
      history: [{ status: 'PENDING', at: now, note: 'Email terverifikasi via OTP. Menunggu review Admin.' }],
      createdAt: now
    };

    db.users.push(newUser);
    if (pending.role === 'company') {
      db.companies.push({
        id: orgId,
        name: pending.name,
        industry: 'Corporate Partner',
        description: 'Perusahaan terdaftar di SponSort.',
        location: pending.location,
        website: '',
        social: '',
        email: pending.email,
        phone: '',
        pic: pending.name,
        status: 'PENDING',
        color,
        preferences: { categories: [], audiences: [], objectives: [], locations: [] }
      });
    } else {
      db.organizers.push({
        id: orgId,
        name: pending.name,
        type: 'Event Organizer',
        description: 'Penyelenggara acara terdaftar di SponSort.',
        location: pending.location,
        website: '',
        social: '',
        email: pending.email,
        phone: '',
        pic: pending.name,
        status: 'PENDING',
        color,
        categories: [],
        audiences: []
      });
    }
    db.saves[orgId] = [];
    writeDb(db);
    clearPendingReg();
    setSessionUser(userId);
    return safeUserPayload(newUser);
  }

  function buildScopedState(db, user) {
    const role = user.role;
    const orgId = user.orgId || '';

    const events = (db.events || []).filter(e => {
      if (e.status === 'DRAFT') return role === 'eo' && e.eoId === orgId;
      return true;
    });

    const ownSaves = (db.saves && db.saves[orgId]) ? db.saves[orgId] : [];
    const saves = {
      eo: role === 'eo' ? [...ownSaves] : [],
      company: role === 'company' ? [...ownSaves] : []
    };

    const proposals = (db.proposals || []).filter(p => {
      if (role === 'eo') return p.eoId === orgId;
      if (role === 'company') return p.companyId === orgId;
      return role === 'admin';
    });

    const conversations = (db.conversations || []).filter(c => {
      if (role === 'eo') return c.eoId === orgId;
      if (role === 'company') return c.companyId === orgId;
      return false;
    });

    const notifications = (db.notifications || []).filter(n => n.recipientOrgId === orgId);

    const acceptedIds = new Set((db.proposals || []).filter(p => p.status === 'ACCEPTED').map(p => p.id));
    const permissions = (db.permissions || []).filter(perm => {
      const isOwn = (role === 'eo' && perm.eoId === orgId) || (role === 'company' && perm.companyId === orgId);
      const isApproved = perm.status === 'APPROVED' && acceptedIds.has(perm.proposalId);
      return isOwn || isApproved;
    });

    const contracts = (db.contracts || []).filter(ctr => {
      if (role === 'eo') return ctr.eoId === orgId;
      if (role === 'company') return ctr.companyId === orgId;
      return role === 'admin';
    });

    return {
      user: safeUserPayload(user),
      organizers: db.organizers || [],
      companies: db.companies || [],
      events,
      saves,
      proposals,
      conversations,
      notifications,
      permissions,
      contracts,
      reviews: db.reviews || [],
      updatedAt: db.updatedAt
    };
  }

  function getScopedState() {
    const user = getCurrentUser();
    if (!user) return null;
    const db = readDb();
    return buildScopedState(db, user);
  }

  function getAdminSnapshot() {
    const user = getCurrentUser();
    if (!user || user.role !== 'admin') return null;
    const db = readDb();
    return {
      admin: safeUserPayload(user),
      users: (db.users || []).map(safeUserPayload),
      organizers: db.organizers || [],
      companies: db.companies || [],
      events: db.events || [],
      proposals: db.proposals || [],
      contracts: db.contracts || [],
      reviews: db.reviews || []
    };
  }

  function requireVerified(user) {
    if (user.status !== 'VERIFIED') {
      throw new Error('Account Verification Required. Akun Pending/Rejected hanya dapat explore sampai status Verified.');
    }
  }

  async function uploadProposal({ companyId, eventId, note, file }) {
    const user = getCurrentUser();
    if (!user || user.role !== 'eo') throw new Error('Hanya Event Organizer yang dapat mengirim proposal.');
    requireVerified(user);

    const eoId = user.orgId;
    if (!companyId || !eventId || !file) {
      throw new Error('Pilih Event Published dan lampirkan dokumen Proposal PDF.');
    }
    if (!/\.pdf$/i.test(file.name)) {
      throw new Error('File proposal harus berekstensi .pdf.');
    }
    if (file.size <= 0 || file.size > 5 * 1024 * 1024) {
      throw new Error('Ukuran file PDF maksimal 5 MB.');
    }
    const headerBytes = new Uint8Array(await file.slice(0, 5).arrayBuffer());
    const magic = String.fromCharCode(...headerBytes);
    if (!magic.startsWith('%PDF-')) {
      throw new Error('File yang diunggah bukan dokumen PDF valid (%PDF- header tidak ditemukan).');
    }

    const db = readDb();
    const company = (db.companies || []).find(c => c.id === companyId);
    if (!company) throw new Error('Company tujuan tidak ditemukan.');
    const event = (db.events || []).find(ev => ev.id === eventId);
    if (!event || event.eoId !== eoId || event.status !== 'PUBLISHED') {
      throw new Error('Proposal hanya dapat dikirim menggunakan Published Event milik Anda.');
    }

    const propId = genId('prop');
    await savePdfBlob(propId, file.name, file);

    const now = isoNow();
    db.proposals.push({
      id: propId,
      eoId,
      companyId,
      eventId,
      filename: file.name,
      fileSize: file.size,
      isSamplePdf: false,
      sentAt: now,
      status: 'NEW',
      viewedAt: null,
      decisionHistory: [{ status: 'NEW', at: now, reason: 'Proposal PDF dikirim oleh EO' }],
      decision: null
    });

    const messages = [];
    const intro = cleanStr(note, 1200);
    if (intro) {
      messages.push({ id: genId('msg'), sender: 'eo', text: intro, sentAt: now });
    }
    db.conversations.push({
      id: genId('chat'),
      companyId,
      eoId,
      eventId,
      proposalId: propId,
      contextType: 'proposal',
      createdAt: now,
      lastActivityAt: now,
      messages
    });

    pushNotify(
      db,
      companyId,
      'New Sponsorship Proposal',
      findOrgName(db, 'eo', eoId) + ' mengirim proposal PDF untuk ' + event.name + '.',
      'proposals',
      propId
    );
    writeDb(db);
    return { ok: true, proposalId: propId, state: buildScopedState(db, user) };
  }

  async function getProposalPdfBlobUrl(proposalId) {
    const user = getCurrentUser();
    if (!user) throw new Error('Silakan login terlebih dahulu.');
    const db = readDb();
    const prop = (db.proposals || []).find(p => p.id === proposalId);
    if (!prop) throw new Error('Proposal tidak ditemukan.');

    const allowed = user.role === 'admin'
      || (user.role === 'eo' && prop.eoId === user.orgId)
      || (user.role === 'company' && prop.companyId === user.orgId);
    if (!allowed) throw new Error('Anda tidak memiliki izin membuka dokumen proposal ini.');

    if (user.role === 'company' && prop.companyId === user.orgId && prop.status === 'NEW') {
      const now = isoNow();
      prop.status = 'IN_REVIEW';
      prop.viewedAt = now;
      prop.decisionHistory.push({ status: 'IN_REVIEW', at: now, reason: 'Proposal PDF opened by Company' });
      pushNotify(
        db,
        prop.eoId,
        'Proposal Dilihat',
        findOrgName(db, 'company', user.orgId) + ' membuka PDF proposal Anda untuk ' + findEventName(db, prop.eventId) + '. Status kini In Review.',
        'proposals',
        propIdCompat(prop)
      );
      writeDb(db);
    }

    const rec = await getPdfRecord(proposalId);
    const blob = rec?.blob || generateSamplePdfBlob();
    const url = URL.createObjectURL(blob);
    return {
      url,
      filename: prop.filename || SAMPLE_PDF_NAME,
      state: buildScopedState(db, user)
    };
  }

  function propIdCompat(p) { return p.id; }

  function downloadSamplePdf() {
    const blob = generateSamplePdfBlob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = SAMPLE_PDF_NAME;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 4000);
  }

  async function dispatch(action, input = {}) {
    const user = getCurrentUser();
    if (!user) throw new Error('Sesi berakhir atau Anda belum masuk. Silakan login kembali.');
    const db = readDb();
    const liveUser = findUserById(db, user.id) || user;
    const role = liveUser.role;
    const orgId = liveUser.orgId || '';

    switch (action) {
      case 'save_event': {
        if (role !== 'eo') throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const eventId = cleanStr(input.id, 64);
        const mode = input.mode === 'PUBLISHED' ? 'PUBLISHED' : 'DRAFT';
        const name = cleanStr(input.name, 120);
        const category = cleanStr(input.category, 60);
        const date = cleanStr(input.date, 20);
        const locationName = cleanStr(input.location, 60);
        const description = cleanStr(input.description, 2500);
        const aud = cleanArr(input.audiences);
        const fundingTarget = Number(input.fundingTarget || 0);
        const sponsorInfo = cleanStr(input.sponsorInfo, 2000);
        const obj = cleanArr(input.objectives);

        if (mode === 'PUBLISHED' && (!name || !category || !date || !locationName || !description || !aud.length || !(fundingTarget > 0))) {
          throw new Error('Lengkapi Event Name, Category, Date, Location, Description, Target Audience, dan Funding Target untuk Publish.');
        }

        let oldIndex = -1;
        let old = null;
        if (eventId) {
          oldIndex = db.events.findIndex(e => e.id === eventId);
          if (oldIndex < 0) throw new Error('Event tidak ditemukan.');
          old = db.events[oldIndex];
          if (old.eoId !== orgId) throw new Error('Anda tidak memiliki akses untuk mengubah event ini.');
          if (old.status === 'CLOSED') throw new Error('Closed Event tidak bisa diedit atau dibuka kembali.');
          if (old.status === 'PUBLISHED' && mode === 'DRAFT') throw new Error('Published Event tidak dapat dikembalikan ke Draft.');
        }

        const colors = ['blue', 'teal', 'purple', 'orange'];
        const event = {
          id: old ? old.id : genId('evt'),
          eoId: orgId,
          name: name || 'Untitled Draft',
          category,
          date,
          location: locationName,
          description,
          audiences: aud,
          fundingTarget: Math.max(0, fundingTarget),
          sponsorInfo,
          objectives: obj,
          status: old && old.status === 'PUBLISHED' ? 'PUBLISHED' : mode,
          createdAt: old ? old.createdAt : isoNow(),
          color: old ? old.color : colors[Math.floor(Math.random() * colors.length)],
          closeReason: old ? (old.closeReason || '') : ''
        };
        if (oldIndex >= 0) db.events[oldIndex] = event;
        else db.events.push(event);
        writeDb(db);
        return { ok: true, event, state: buildScopedState(db, liveUser) };
      }

      case 'close_event': {
        if (role !== 'eo') throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const ev = db.events.find(e => e.id === input.id);
        if (!ev || ev.eoId !== orgId) throw new Error('Event tidak ditemukan.');
        if (ev.status !== 'PUBLISHED') throw new Error('Hanya Published Event yang dapat ditutup secara manual.');
        const reason = cleanStr(input.reason, 120);
        const note = cleanStr(input.note, 600);
        if (!reason || (reason === 'Other' && !note)) {
          throw new Error('Pilih alasan penutupan dan isi keterangan tambahan jika memilih Other.');
        }
        ev.status = 'CLOSED';
        ev.closeReason = reason + (note ? ' — ' + note : '');
        ev.closeSource = 'MANUAL';
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'toggle_save': {
        if (!['eo', 'company'].includes(role)) throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const targetId = cleanStr(input.targetId, 64);
        const exists = role === 'eo'
          ? db.companies.some(c => c.id === targetId)
          : db.events.some(e => e.id === targetId);
        if (!exists) throw new Error('Item yang ingin disimpan tidak ditemukan.');
        if (!Array.isArray(db.saves[orgId])) db.saves[orgId] = [];
        const cur = db.saves[orgId];
        let saved = false;
        if (cur.includes(targetId)) {
          db.saves[orgId] = cur.filter(x => x !== targetId);
        } else {
          cur.push(targetId);
          saved = true;
        }
        writeDb(db);
        return { ok: true, saved, state: buildScopedState(db, liveUser) };
      }

      case 'send_interest': {
        if (role !== 'company') throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const eventId = cleanStr(input.eventId, 64);
        const message = cleanStr(input.message, 2000);
        if (!eventId || !message) throw new Error('Event dan isi pesan tidak boleh kosong.');
        const ev = db.events.find(e => e.id === eventId);
        if (!ev || ev.status !== 'PUBLISHED') throw new Error('Event tidak lagi tersedia atau bukan status Published.');
        let conv = db.conversations.find(c => c.contextType === 'interest' && c.eventId === eventId && c.companyId === orgId);
        const now = isoNow();
        if (!conv) {
          conv = {
            id: genId('chat'),
            companyId: orgId,
            eoId: ev.eoId,
            eventId,
            proposalId: null,
            contextType: 'interest',
            createdAt: now,
            lastActivityAt: now,
            messages: []
          };
          db.conversations.push(conv);
        }
        conv.messages.push({
          id: genId('msg'),
          sender: 'company',
          text: message,
          sentAt: now,
          isInitialInterest: conv.messages.length === 0
        });
        conv.lastActivityAt = now;
        pushNotify(db, ev.eoId, 'New Event Interest', findOrgName(db, 'company', orgId) + ' tertarik dengan ' + ev.name + '.', 'messages', conv.id);
        writeDb(db);
        return { ok: true, chatId: conv.id, state: buildScopedState(db, liveUser) };
      }

      case 'mark_proposal_viewed': {
        if (role !== 'company') throw new Error('Akses ditolak.');
        const prop = db.proposals.find(p => p.id === input.id);
        if (!prop || prop.companyId !== orgId) throw new Error('Proposal tidak ditemukan.');
        if (prop.status === 'NEW') {
          const now = isoNow();
          prop.status = 'IN_REVIEW';
          prop.viewedAt = now;
          prop.decisionHistory.push({ status: 'IN_REVIEW', at: now, reason: 'Proposal opened by Company' });
          pushNotify(db, prop.eoId, 'Proposal Dilihat', findOrgName(db, 'company', orgId) + ' telah membuka proposal PDF untuk ' + findEventName(db, prop.eventId) + '.', 'proposals', prop.id);
          writeDb(db);
        }
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'decide_proposal': {
        if (role !== 'company') throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const prop = db.proposals.find(p => p.id === input.id);
        if (!prop || prop.companyId !== orgId) throw new Error('Proposal tidak ditemukan.');
        const decision = String(input.decision || '').toUpperCase();
        const category = cleanStr(input.category, 120);
        const note = cleanStr(input.note, 800);
        if (!['ACCEPTED', 'REJECTED'].includes(decision)) throw new Error('Keputusan proposal tidak valid.');
        if (decision === 'REJECTED' && (!category || (category === 'Other' && !note))) {
          throw new Error('Pilih alasan penolakan. Jika memilih Other, catatan wajib diisi.');
        }
        if (prop.status === 'REJECTED' && decision === 'ACCEPTED') {
          throw new Error('Proposal yang sudah Rejected tidak dapat diubah menjadi Accepted.');
        }
        if (decision === 'ACCEPTED' && prop.status !== 'IN_REVIEW') {
          throw new Error('Proposal harus dibuka (IN_REVIEW) sebelum diterima.');
        }
        if (decision === 'REJECTED' && !['IN_REVIEW', 'ACCEPTED'].includes(prop.status)) {
          throw new Error('Buka PDF proposal (IN_REVIEW) terlebih dahulu sebelum menolak.');
        }

        const now = isoNow();
        const wasAccepted = prop.status === 'ACCEPTED';
        prop.status = decision;
        prop.decision = { status: decision, category, note, at: now };
        prop.decisionHistory.push({ status: decision, at: now, reason: (category + (note ? ' — ' + note : '')).trim() });

        const compName = findOrgName(db, 'company', orgId);
        const evtName = findEventName(db, prop.eventId);

        if (decision === 'ACCEPTED') {
          let perm = db.permissions.find(x => x.proposalId === prop.id);
          if (perm) {
            perm.status = 'REQUESTED';
            perm.requestedAt = now;
            perm.decidedAt = null;
          } else {
            db.permissions.push({
              id: genId('perm'),
              eoId: prop.eoId,
              companyId: orgId,
              proposalId: prop.id,
              status: 'REQUESTED',
              requestedAt: now,
              decidedAt: null
            });
          }
          pushNotify(db, prop.eoId, 'Proposal Accepted', compName + ' menerima proposal ' + evtName + '.', 'proposals', prop.id);
          pushNotify(db, prop.eoId, 'Partner Kami Logo Permission', compName + ' meminta izin menampilkan logo EO Anda pada bagian Partner Kami.', 'proposals', prop.id);
        } else {
          db.permissions.forEach(perm => {
            if (perm.proposalId === prop.id) {
              perm.status = 'REVOKED';
              perm.decidedAt = now;
            }
          });
          pushNotify(db, prop.eoId, wasAccepted ? 'Accepted Changed to Rejected' : 'Proposal Rejected', compName + ' menolak proposal ' + evtName + '. Alasan: ' + category + '.', 'proposals', prop.id);
        }
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'decide_logo': {
        if (role !== 'eo') throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const permissionStatus = String(input.status || '').toUpperCase();
        if (!['APPROVED', 'DECLINED'].includes(permissionStatus)) throw new Error('Status izin logo tidak valid.');
        const prop = db.proposals.find(p => p.id === input.id);
        if (!prop || prop.eoId !== orgId || prop.status !== 'ACCEPTED') throw new Error('Permintaan izin logo tidak tersedia.');
        const perm = db.permissions.find(x => x.proposalId === prop.id && x.status === 'REQUESTED');
        if (!perm) throw new Error('Permintaan izin logo sudah diproses atau tidak ditemukan.');
        perm.status = permissionStatus;
        perm.decidedAt = isoNow();
        pushNotify(
          db,
          prop.companyId,
          'Partner Kami Logo ' + (permissionStatus === 'APPROVED' ? 'Disetujui' : 'Ditolak'),
          findOrgName(db, 'eo', orgId) + (permissionStatus === 'APPROVED' ? ' menyetujui' : ' menolak') + ' penayangan logo di profil Partner Kami.',
          'proposals',
          prop.id
        );
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'send_message': {
        if (!['eo', 'company'].includes(role)) throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const text = cleanStr(input.message, 2000);
        if (!text) throw new Error('Pesan tidak boleh kosong.');
        const c = db.conversations.find(x => x.id === input.chatId);
        if (!c || (role === 'eo' && c.eoId !== orgId) || (role === 'company' && c.companyId !== orgId)) {
          throw new Error('Percakapan tidak tersedia.');
        }
        const now = isoNow();
        c.messages.push({ id: genId('msg'), sender: role, text, sentAt: now });
        c.lastActivityAt = now;
        const recipientOrgId = role === 'eo' ? c.companyId : c.eoId;
        pushNotify(db, recipientOrgId, 'New Message', 'Pesan baru terkait ' + findEventName(db, c.eventId) + '.', 'messages', c.id);
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'mark_notifications_read': {
        const nid = cleanStr(input.id, 64);
        db.notifications.forEach(n => {
          if (n.recipientOrgId === orgId && (!nid || n.id === nid)) {
            n.read = true;
          }
        });
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'update_profile': {
        if (!['eo', 'company'].includes(role)) throw new Error('Akses ditolak.');
        const name = cleanStr(input.name, 120);
        if (!name) throw new Error('Nama organisasi atau perusahaan tidak boleh kosong.');
        const list = role === 'company' ? db.companies : db.organizers;
        const org = list.find(x => x.id === orgId);
        if (org) {
          org.name = name;
          if (role === 'company') {
            org.industry = cleanStr(input.type, 80);
          } else {
            org.type = cleanStr(input.type, 80);
            org.categories = cleanArr(input.categories);
            org.audiences = cleanArr(input.audiences);
          }
          org.description = cleanStr(input.description, 2500);
          org.location = cleanStr(input.location, 60);
          org.website = cleanStr(input.website, 240);
          org.social = cleanStr(input.social, 120);
          org.email = cleanStr(input.email, 160);
          org.phone = cleanStr(input.phone, 40);
          org.pic = cleanStr(input.pic, 120);
        }
        liveUser.name = name;
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'update_preferences': {
        if (role !== 'company') throw new Error('Akses ditolak.');
        const comp = db.companies.find(c => c.id === orgId);
        if (comp) {
          comp.preferences = {
            categories: cleanArr(input.categories),
            audiences: cleanArr(input.audiences),
            objectives: cleanArr(input.objectives),
            locations: cleanArr(input.locations)
          };
        }
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'resubmit_account': {
        if (liveUser.status !== 'REJECTED' || Number(liveUser.attempts || 1) >= 3) {
          throw new Error('Pengajuan ulang tidak tersedia untuk status atau jumlah percobaan saat ini.');
        }
        const now = isoNow();
        liveUser.status = 'PENDING';
        liveUser.attempts = Number(liveUser.attempts || 1) + 1;
        liveUser.rejectionCategory = '';
        liveUser.rejectionNote = '';
        liveUser.history.push({ status: 'PENDING', at: now, note: 'Data akun diperbaiki dan diajukan ulang.' });
        const orgList = role === 'company' ? db.companies : db.organizers;
        const org = orgList.find(x => x.id === orgId);
        if (org) org.status = 'PENDING';
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'request_review': {
        if (liveUser.status !== 'REJECTED' || Number(liveUser.attempts || 1) < 3) {
          throw new Error('Request Review hanya tersedia setelah 3 kali penolakan.');
        }
        liveUser.reviewRequested = true;
        liveUser.history.push({ status: 'REQUEST_REVIEW', at: isoNow(), note: 'User meminta manual review setelah 3 penolakan.' });
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'simulate_status': {
        const status = String(input.status || '').toUpperCase();
        if (!['VERIFIED', 'PENDING', 'REJECTED'].includes(status)) throw new Error('Status simulasi tidak valid.');
        const now = isoNow();
        liveUser.status = status;
        if (status === 'REJECTED') {
          liveUser.rejectionCategory = 'Incomplete Information';
          liveUser.rejectionNote = 'Simulasi: profil dan dokumen organisasi perlu dilengkapi.';
          liveUser.attempts = Math.min(3, Math.max(1, Number(liveUser.attempts || 1)));
        } else {
          liveUser.rejectionCategory = '';
          liveUser.rejectionNote = '';
        }
        liveUser.history.push({ status, at: now, note: 'Perubahan status simulasi dari Settings.' });
        const orgList = role === 'company' ? db.companies : db.organizers;
        const org = orgList.find(x => x.id === orgId);
        if (org) org.status = status;
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'create_contract': {
        if (!['eo', 'company'].includes(role)) throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const propId = cleanStr(input.proposalId, 64);
        const agreedAmount = Number(input.agreedAmount || 0);
        const benefits = cleanArr(input.benefits);
        if (!propId || !(agreedAmount > 0) || !benefits.length) {
          throw new Error('Lengkapi nilai kontrak (> 0) dan minimal 1 poin benefit/klausul MoU.');
        }
        const prop = db.proposals.find(p => p.id === propId);
        if (!prop) throw new Error('Proposal tidak ditemukan.');
        if ((role === 'eo' && prop.eoId !== orgId) || (role === 'company' && prop.companyId !== orgId)) {
          throw new Error('Anda tidak memiliki akses membuat kontrak untuk proposal ini.');
        }
        if (prop.status !== 'ACCEPTED') throw new Error('Kontrak MoU hanya dapat dibuat untuk proposal berstatus Accepted.');
        if (db.contracts.some(c => c.proposalId === propId)) {
          throw new Error('Kontrak MoU untuk proposal ini sudah tersedia.');
        }

        const m1 = Math.round(agreedAmount * 0.30);
        const m2 = Math.round(agreedAmount * 0.50);
        const m3 = Math.max(0, agreedAmount - m1 - m2);
        const now = isoNow();
        const d = new Date();
        const ctrId = genId('ctr');
        const ctrNum = `SPONSORT/MOU/${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}-${Math.random().toString(16).slice(2, 6).toUpperCase()}`;

        const contract = {
          id: ctrId,
          proposalId: propId,
          eoId: prop.eoId,
          companyId: prop.companyId,
          eventId: prop.eventId,
          contractNumber: ctrNum,
          agreedAmount,
          benefits,
          eoSigned: false,
          eoSignedAt: null,
          companySigned: false,
          companySignedAt: null,
          escrowStatus: 'UNFUNDED',
          fundedAt: null,
          createdAt: now,
          milestones: [
            { index: 1, title: 'Milestone 1: Publikasi Media & Branding Awal', percentage: 30, amount: m1, status: 'LOCKED', proofNotes: '', proofUrl: '', submittedAt: null, releasedAt: null },
            { index: 2, title: 'Milestone 2: Pelaksanaan Hari-H & Aktivasi Booth', percentage: 50, amount: m2, status: 'LOCKED', proofNotes: '', proofUrl: '', submittedAt: null, releasedAt: null },
            { index: 3, title: 'Milestone 3: Laporan Akhir (LPJ) & Audit Dampak', percentage: 20, amount: m3, status: 'LOCKED', proofNotes: '', proofUrl: '', submittedAt: null, releasedAt: null }
          ]
        };
        db.contracts.push(contract);
        const otherOrgId = role === 'eo' ? prop.companyId : prop.eoId;
        pushNotify(db, otherOrgId, 'Kontrak MoU Dibuat', findOrgName(db, role, orgId) + ' menyiapkan draf Kontrak Digital MoU untuk ' + findEventName(db, prop.eventId) + '.', 'contracts', ctrId);
        writeDb(db);
        return { ok: true, contract, state: buildScopedState(db, liveUser) };
      }

      case 'sign_contract': {
        if (!['eo', 'company'].includes(role)) throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const c = db.contracts.find(x => x.id === input.contractId);
        if (!c || (role === 'eo' && c.eoId !== orgId) || (role === 'company' && c.companyId !== orgId)) {
          throw new Error('Kontrak tidak ditemukan.');
        }
        const now = isoNow();
        if (role === 'eo') {
          if (c.eoSigned) throw new Error('Pihak EO sudah menandatangani kontrak ini.');
          c.eoSigned = true;
          c.eoSignedAt = now;
        } else {
          if (c.companySigned) throw new Error('Pihak Company sudah menandatangani kontrak ini.');
          c.companySigned = true;
          c.companySignedAt = now;
        }
        const otherOrgId = role === 'eo' ? c.companyId : c.eoId;
        pushNotify(db, otherOrgId, 'MoU Ditandatangani', findOrgName(db, role, orgId) + ' menandatangani kontrak ' + c.contractNumber + ' secara digital.', 'contracts', c.id);
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'fund_escrow': {
        if (role !== 'company') throw new Error('Hanya Company yang dapat mendanai escrow.');
        requireVerified(liveUser);
        const c = db.contracts.find(x => x.id === input.contractId);
        if (!c || c.companyId !== orgId) throw new Error('Kontrak tidak ditemukan.');
        if (!c.eoSigned || !c.companySigned) throw new Error('Kedua pihak harus menandatangani MoU sebelum pendanaan escrow.');
        if (c.escrowStatus !== 'UNFUNDED') throw new Error('Rekening escrow sudah didanai.');
        c.escrowStatus = 'FUNDED';
        c.fundedAt = isoNow();
        pushNotify(db, c.eoId, 'Dana Escrow Terkunci (Funded)', findOrgName(db, 'company', orgId) + ' mendanai rekening escrow untuk ' + findEventName(db, c.eventId) + '.', 'contracts', c.id);
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'submit_milestone': {
        if (role !== 'eo') throw new Error('Hanya EO yang dapat mengunggah bukti milestone.');
        requireVerified(liveUser);
        const c = db.contracts.find(x => x.id === input.contractId);
        const mIndex = Number(input.milestoneIndex || 0);
        const proofNotes = cleanStr(input.proofNotes, 2000);
        const proofUrl = cleanStr(input.proofUrl, 500);
        if (!c || c.eoId !== orgId) throw new Error('Kontrak tidak ditemukan.');
        if (c.escrowStatus !== 'FUNDED') throw new Error('Escrow harus berstatus FUNDED sebelum mengunggah bukti milestone.');
        if (!proofNotes) throw new Error('Lengkapi catatan bukti/LPJ milestone sebelum mengirim.');
        const m = c.milestones.find(x => x.index === mIndex);
        if (!m) throw new Error('Milestone tidak ditemukan.');
        if (m.status !== 'LOCKED') throw new Error('Milestone ini sudah diajukan atau telah dicairkan.');
        m.status = 'SUBMITTED';
        m.proofNotes = proofNotes;
        m.proofUrl = proofUrl;
        m.submittedAt = isoNow();
        pushNotify(db, c.companyId, 'Bukti Milestone Diunggah', findOrgName(db, 'eo', orgId) + ' mengunggah bukti untuk ' + m.title + '.', 'contracts', c.id);
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'release_milestone': {
        if (role !== 'company') throw new Error('Hanya Company yang dapat mencairkan dana milestone.');
        requireVerified(liveUser);
        const c = db.contracts.find(x => x.id === input.contractId);
        const mIndex = Number(input.milestoneIndex || 0);
        if (!c || c.companyId !== orgId) throw new Error('Kontrak tidak ditemukan.');
        if (c.escrowStatus !== 'FUNDED') throw new Error('Escrow harus berstatus FUNDED untuk mencairkan milestone.');
        const m = c.milestones.find(x => x.index === mIndex);
        if (!m) throw new Error('Milestone tidak ditemukan.');
        if (m.status !== 'SUBMITTED') throw new Error('EO harus mengunggah bukti (SUBMITTED) sebelum dana dicairkan.');
        m.status = 'RELEASED';
        m.releasedAt = isoNow();
        if (c.milestones.every(x => x.status === 'RELEASED')) {
          c.escrowStatus = 'COMPLETED';
        }
        pushNotify(db, c.eoId, 'Dana Milestone Dicairkan', findOrgName(db, 'company', orgId) + ' memverifikasi dan mencairkan dana ' + m.title + '.', 'contracts', c.id);
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'submit_review': {
        if (!['eo', 'company'].includes(role)) throw new Error('Akses ditolak.');
        requireVerified(liveUser);
        const contractId = cleanStr(input.contractId, 64);
        const rating = Number(input.rating || 5);
        const tags = cleanArr(input.tags);
        const comment = cleanStr(input.comment, 2000);
        if (!contractId || rating < 1 || rating > 5 || !comment) {
          throw new Error('Pilih kontrak, beri rating 1-5 bintang, dan tuliskan ulasan Anda.');
        }
        const c = db.contracts.find(x => x.id === contractId);
        if (!c || (role === 'eo' && c.eoId !== orgId) || (role === 'company' && c.companyId !== orgId)) {
          throw new Error('Kontrak tidak ditemukan.');
        }
        if (db.reviews.some(r => r.contractId === contractId && r.fromOrgId === orgId)) {
          throw new Error('Anda sudah memberikan ulasan untuk kontrak ini.');
        }
        const toOrgId = role === 'eo' ? c.companyId : c.eoId;
        const toRole = role === 'eo' ? 'company' : 'eo';
        const revId = genId('rev');
        db.reviews.push({
          id: revId,
          contractId,
          fromOrgId: orgId,
          fromRole: role,
          toOrgId,
          toRole,
          rating,
          tags,
          comment,
          createdAt: isoNow()
        });
        pushNotify(db, toOrgId, 'Ulasan Kredibilitas Baru', findOrgName(db, role, orgId) + ' memberikan rating ' + rating + '/5 bintang untuk kolaborasi Anda.', 'reviews', revId);
        writeDb(db);
        return { ok: true, state: buildScopedState(db, liveUser) };
      }

      case 'admin_decide': {
        if (role !== 'admin') throw new Error('Hanya Admin yang dapat melakukan verifikasi.');
        const target = db.users.find(u => u.id === input.userId);
        if (!target) throw new Error('Akun pengguna tidak ditemukan.');
        if (target.role === 'admin') throw new Error('Akun admin tidak diubah melalui panel ini.');
        const status = String(input.status || '').toUpperCase();
        if (!['VERIFIED', 'PENDING', 'REJECTED'].includes(status)) throw new Error('Status keputusan admin tidak valid.');
        const category = status === 'REJECTED' ? (cleanStr(input.category, 120) || 'Incomplete Information') : '';
        const note = cleanStr(input.note, 800);
        const now = isoNow();
        target.status = status;
        if (status === 'REJECTED') {
          target.rejectionCategory = category;
          target.rejectionNote = note;
        } else {
          target.rejectionCategory = '';
          target.rejectionNote = '';
          if (status === 'VERIFIED') target.reviewRequested = false;
        }
        const historyNote = status === 'VERIFIED'
          ? 'Disetujui oleh Tim Verifikasi Admin.'
          : (status === 'REJECTED'
            ? 'Ditolak oleh Admin (' + category + (note ? ' — ' + note : '') + ').'
            : 'Dikembalikan ke antrean Pending oleh Admin.');
        target.history.push({ status, at: now, note: historyNote });

        const orgList = target.role === 'company' ? db.companies : db.organizers;
        const org = orgList.find(x => x.id === target.orgId);
        if (org) org.status = status;
        if (target.orgId) {
          pushNotify(db, target.orgId, 'Status Verifikasi: ' + status, historyNote, 'settings', '');
        }
        writeDb(db);
        return { ok: true, users: db.users.map(safeUserPayload) };
      }

      case 'reset_demo': {
        await clearUserPdfs();
        const fresh = defaultData();
        writeDb(fresh);
        let nextUser = findUserById(fresh, liveUser.id);
        if (!nextUser) {
          const fallback = role === 'company' ? 'usr-cmp-demo' : (role === 'admin' ? 'usr-admin' : 'usr-eo-demo');
          setSessionUser(fallback);
          nextUser = findUserById(fresh, fallback);
        }
        return { ok: true, state: buildScopedState(fresh, nextUser) };
      }

      default:
        throw new Error('Action tidak dikenali.');
    }
  }

  function subscribe(callback) {
    const handler = () => callback();
    window.addEventListener('storage', (e) => {
      if (e.key === DB_KEY || e.key === SESSION_KEY) handler();
    });
    if (bc) {
      bc.addEventListener('message', handler);
    }
  }

  window.SponsortStore = {
    getCurrentUser,
    login,
    loginDemoRole,
    logout,
    requireAuth,
    workspaceUrl,
    sanitizeNextUrl,
    getPendingReg,
    clearPendingReg,
    startRegistration,
    resendOtp,
    verifyOtpAndCreateAccount,
    getScopedState,
    getAdminSnapshot,
    uploadProposal,
    getProposalPdfBlobUrl,
    downloadSamplePdf,
    dispatch,
    subscribe
  };
})();
