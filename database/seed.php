<?php
/**
 * SponSort Database Seeder & SQL Snapshot Builder
 * Run via CLI: php database/seed.php
 * Populates demo accounts (password: password123), events, proposals across all
 * 4 lifecycle states, AES-256-GCM encrypted chat messages, Partner Kami approvals,
 * notifications, saved items, and generates real sample PDF files.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$conn = db();

// Clean existing transactional & profile tables while keeping lookup tables intact
$conn->query('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'notification',
    'partner_display_approval',
    'message',
    'conversation',
    'proposal',
    'saved_company',
    'saved_event',
    'event_target_audience',
    'event_event_category',
    'event',
    'eo_target_audience',
    'eo_event_category',
    'company_objective',
    'company_interest',
    'company',
    'event_organizer',
    'user_account',
] as $tbl) {
    $conn->query("TRUNCATE TABLE `$tbl`");
}
$conn->query('SET FOREIGN_KEY_CHECKS = 1');

$demoHash = password_hash('password123', PASSWORD_BCRYPT);

// 1. User Accounts (1 Admin, 3 Verified EO, 3 Verified Company, 1 Pending Company)
$users = [
    // [user_id, email, role, verification_status, verified_by, verified_at, rejection_reason, display_name]
    [1, 'admin@sponsort.id',         'ADMIN',   'VERIFIED', null, '2026-10-01 08:00:00', null, 'Tim Verifikasi SponSort'],
    [2, 'eo@northstar.id',           'EO',      'VERIFIED', 1,    '2026-10-02 09:00:00', null, null],
    [3, 'eo@pixelforge.id',          'EO',      'VERIFIED', 1,    '2026-10-03 10:00:00', null, null],
    [4, 'eo@civicmakers.id',         'EO',      'VERIFIED', 1,    '2026-10-04 11:00:00', null, null],
    [5, 'company@verdant.id',        'COMPANY', 'VERIFIED', 1,    '2026-10-02 09:30:00', null, null],
    [6, 'company@aurora.id',         'COMPANY', 'VERIFIED', 1,    '2026-10-03 10:30:00', null, null],
    [7, 'company@orbit.id',          'COMPANY', 'VERIFIED', 1,    '2026-10-04 11:30:00', null, null],
    [8, 'company@solunafoods.id',    'COMPANY', 'PENDING',  null, null,                  null, null],
];

$stmtUser = $conn->prepare(
    'INSERT INTO user_account (user_id, email, password_hash, role, is_active, verification_status, verified_by_admin_id, verified_at, rejection_reason, display_name, created_at)
     VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, NOW())'
);
foreach ($users as $u) {
    $stmtUser->bind_param('issssisss', $u[0], $u[1], $demoHash, $u[2], $u[3], $u[4], $u[5], $u[6], $u[7]);
    $stmtUser->execute();
}
$stmtUser->close();

// 2. Event Organizers
$eos = [
    [
        2, 'Northstar Collective', 1,
        'Komunitas kreatif lintas kampus dan profesional muda yang menghadirkan konferensi, workshop, dan kolaborasi berdampak di sektor industri kreatif serta ekonomi berkelanjutan.',
        'Jakarta', 'https://northstar.id', '@northstar.id', 'Raka Pratama (Partnership Lead)', '0812-8800-1122', 1, 'blue'
    ],
    [
        3, 'PixelForge Community', 2,
        'Komunitas pengembang teknologi, desainer produk, dan penyelenggara hackathon serta workshop AI terapan untuk mahasiswa dan talenta digital Indonesia.',
        'Bandung', 'https://pixelforge.id', '@pixelforge.id', 'Dina Kartika', '0813-7700-3344', 1, 'purple'
    ],
    [
        4, 'Civic Makers Semarang', 4,
        'Penggerak inisiatif sosial, literasi digital UMKM, dan festival komunitas berkelanjutan di Jawa Tengah.',
        'Semarang', 'https://civicmakers.id', '@civicmakers.smg', 'Bima Nugraha', '0815-6600-5566', 0, 'green'
    ],
];
$stmtEo = $conn->prepare(
    'INSERT INTO event_organizer (user_id, role, name, organization_type_id, description, location, website, social_media, pic_name, pic_contact, show_contact, avatar_color)
     VALUES (?, "EO", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($eos as $eo) {
    $stmtEo->bind_param('isissssssis', $eo[0], $eo[1], $eo[2], $eo[3], $eo[4], $eo[5], $eo[6], $eo[7], $eo[8], $eo[9], $eo[10]);
    $stmtEo->execute();
}
$stmtEo->close();

// EO Preferences (>=3 categories, >=2 audiences)
$eoCats = [
    [2, 1], [2, 2], [2, 4], [2, 5],
    [3, 2], [3, 3], [3, 1],
    [4, 4], [4, 2], [4, 6],
];
foreach ($eoCats as [$eoId, $catId]) {
    db_exec('INSERT INTO eo_event_category (eo_id, category_id) VALUES (?, ?)', 'ii', [$eoId, $catId]);
}
$eoAuds = [
    [2, 1], [2, 2], [2, 3],
    [3, 1], [3, 2], [3, 6],
    [4, 3], [4, 4], [4, 6],
];
foreach ($eoAuds as [$eoId, $audId]) {
    db_exec('INSERT INTO eo_target_audience (eo_id, audience_id) VALUES (?, ?)', 'ii', [$eoId, $audId]);
}

// 3. Companies
$companies = [
    [
        5, 'Verdant Labs', 1,
        'Perusahaan teknologi hijau dan produk gaya hidup berkelanjutan yang aktif mendanai event edukasi, konferensi komunitas, dan program CSR generasi muda.',
        'Jakarta', 'https://verdantlabs.id', '@verdantlabs.id', 'Nadia Kusuma (Brand Partnership)', 'partnerships@verdant.id', 1, 'green'
    ],
    [
        6, 'Aurora Creative Group', 3,
        'Grup merek lifestyle dan media kreatif yang berfokus pada aktivasi seni, pameran, serta festival anak muda di kota besar Indonesia.',
        'Jakarta', 'https://auroracreative.id', '@auroracreative.id', 'Kevin Halim', 'brand@aurora.id', 1, 'purple'
    ],
    [
        7, 'Orbit Digital', 2,
        'Perusahaan platform cloud dan AI developer tools yang mendukung kompetisi teknologi, hackathon kampus, serta pengembangan talenta digital nasional.',
        'Bandung', 'https://orbitdigital.id', '@orbitdigital.id', 'Salsa Azzahra', 'devrel@orbit.id', 1, 'blue'
    ],
    [
        8, 'Soluna Foods', 4,
        'Produsen makanan dan minuman sehat berbahan lokal untuk segmen mahasiswa dan keluarga aktif, saat ini menunggu verifikasi Admin.',
        'Surabaya', 'https://solunafoods.id', '@solunafoods.id', 'Arman Wijaya', 'marketing@solunafoods.id', 0, 'orange'
    ],
];
$stmtCmp = $conn->prepare(
    'INSERT INTO company (user_id, role, name, industry_id, description, location, website, social_media, pic_name, pic_contact, show_contact, avatar_color)
     VALUES (?, "COMPANY", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($companies as $c) {
    $stmtCmp->bind_param('isissssssis', $c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6], $c[7], $c[8], $c[9], $c[10]);
    $stmtCmp->execute();
}
$stmtCmp->close();

// Company Preferences (>=3 interests, >=2 objectives)
$cmpInterests = [
    [5, 1], [5, 2], [5, 3], [5, 6],
    [6, 3], [6, 5], [6, 8],
    [7, 1], [7, 2], [7, 4],
    [8, 3], [8, 5], [8, 7],
];
foreach ($cmpInterests as [$cId, $iId]) {
    db_exec('INSERT INTO company_interest (company_id, interest_id) VALUES (?, ?)', 'ii', [$cId, $iId]);
}
$cmpObjectives = [
    [5, 1], [5, 2], [5, 3],
    [6, 1], [6, 4],
    [7, 3], [7, 5], [7, 6],
    [8, 1], [8, 4],
];
foreach ($cmpObjectives as [$cId, $oId]) {
    db_exec('INSERT INTO company_objective (company_id, objective_id) VALUES (?, ?)', 'ii', [$cId, $oId]);
}

// 4. Events (6 rich events)
$events = [
    [
        1, 2, 'Nusantara Creative & Green Economy Summit 2027',
        '2027-02-18', '2027-02-19', 'Jakarta',
        'Konferensi dua hari yang mempertemukan 1.200 mahasiswa, kreator muda, dan pemimpin industri hijau untuk membahas ekonomi kreatif, inovasi berkelanjutan, dan peluang karier masa depan.',
        'AGGREGATE', 85000000, 1200,
        'Dana Tunai & Co-Branding Booth',
        'Logo utama pada panggung & seluruh materi publikasi, booth aktivasi eksklusif 3x3m, sesi keynote 15 menit, akses database peserta opt-in, serta laporan dampak acara.',
        'Proposal kemitraan atau komitmen minimal paket Silver (IDR 15 Juta), materi visual brand format vektor (SVG/AI) H-14.',
        'Brand selaras dengan isu keberlanjutan, edukasi, teknologi, atau pemberdayaan talenta muda.',
        'SDG 8: Decent Work & Economic Growth', 'PUBLISHED',
        'Raka Pratama', '0812-8800-1122', 1
    ],
    [
        2, 2, 'Campus Startup & Career Expo Jakarta 2027',
        '2027-03-14', '2027-03-15', 'Jakarta',
        'Pameran karier, pitching startup mahasiswa, dan workshop kesiapan kerja bersama 40+ perusahaan mitra untuk menjembatani talenta muda ke dunia kerja layak.',
        'AGGREGATE', 60000000, 900,
        'Main Sponsor / Booth Rekrutmen / Workshop Partner',
        'Booth rekrutmen strategis, sesi company profile & hiring talk, penayangan video brand di main stage, serta promosi di 15 BEM kampus Jabodetabek.',
        'Menyediakan materi presentasi atau lowongan magang/kerja bagi mahasiswa tingkat akhir.',
        'Terbuka untuk perusahaan teknologi, fintech, FMCG, dan konsultan karier.',
        'SDG 8: Decent Work & Economic Growth', 'PUBLISHED',
        'Raka Pratama', '0812-8800-1122', 1
    ],
    [
        3, 2, 'EcoYouth Packaging & Circular Workshop',
        '2027-04-08', '2027-04-08', 'Bandung',
        'Workshop intensif desain kemasan ramah lingkungan dan ekonomi sirkular untuk 250 pelaku UMKM kreatif dan mahasiswa desain produk.',
        'SINGLE', 25000000, 250,
        'Exclusive Single Title Sponsor',
        'Hak penamaan eksklusif acara (Presented by Brand), distribusi produk sampel ke seluruh peserta, liputan media komunitas, dan dokumentasi video profesional.',
        'Sponsor tunggal berkomitmen penuh terhadap pendanaan workshop dan materi praktik peserta.',
        'Diutamakan brand dengan komitmen Sustainability / ESG / Material ramah lingkungan.',
        'SDG 12: Responsible Consumption & Production', 'PUBLISHED',
        'Alya Putri', '0812-9900-4455', 0
    ],
    [
        4, 3, 'Bandung AI & Civic Hackathon 2027',
        '2027-03-27', '2027-03-29', 'Bandung',
        'Kompetisi hackathon 48 jam bagi 400 developer dan mahasiswa untuk membangun solusi digital bagi layanan publik, edukasi, dan efisiensi energi.',
        'AGGREGATE', 95000000, 400,
        'Cloud Credits, Dana Hadiah & Tech Mentoring',
        'Branding pada sertifikat & website hackathon, API/SDK challenge track khusus brand, juri tamu dari tim engineering sponsor, serta talent scouting pemenang.',
        'Menyediakan minimal 1 mentor teknis atau paket hadiah kategori tantangan.',
        'Perusahaan teknologi, cloud, telekomunikasi, atau perbankan digital.',
        'SDG 4: Quality Education', 'PUBLISHED',
        'Dina Kartika', '0813-7700-3344', 1
    ],
    [
        5, 4, 'Semarang UMKM Digital & Partnership Festival',
        '2027-04-22', '2027-04-24', 'Semarang',
        'Festival tiga hari yang menghubungkan 80 UMKM lokal Jawa Tengah dengan mentor bisnis, platform digital, dan mitra korporasi untuk memperluas pasar berkelanjutan.',
        'AGGREGATE', 50000000, 1500,
        'Dana Tunai & Dukungan Logistik Acara',
        'Tenancy booth produk, logo pada seluruh gapura dan photobooth festival, serta sesi kurasi produk unggulan bersama mitra korporasi.',
        'Mendukung inisiatif pemberdayaan UMKM atau literasi keuangan daerah.',
        'Terbuka untuk sektor perbankan, fintech, FMCG, dan logistik.',
        'SDG 17: Partnerships for the Goals', 'PUBLISHED',
        'Bima Nugraha', '0815-6600-5566', 1
    ],
    [
        6, 2, 'Zero-Waste Campus Music & Art Showcase',
        '2027-05-16', '2027-05-16', 'Yogyakarta',
        'Draft showcase musik indie dan pameran instalasi daur ulang yang mengusung konsep zero-waste event management bagi komunitas kreatif Yogyakarta.',
        'AGGREGATE', 45000000, 700,
        'Stage Sponsor & Activation Booth',
        'Branding panggung utama, aktivasi produk di area festival, serta kampanye media sosial bersama 10 kreator lokal.',
        'Mendukung prinsip pengelolaan sampah acara bebas plastik sekali pakai.',
        'Lifestyle, F&B sehat, dan brand berkelanjutan.',
        'SDG 12: Responsible Consumption & Production', 'DRAFT',
        'Raka Pratama', '0812-8800-1122', 0
    ],
];

$stmtEv = $conn->prepare(
    'INSERT INTO event (event_id, eo_id, name, start_date, end_date, location, description, sponsorship_mode, funding_target, estimated_attendees, sponsorship_type, benefits, requirements, event_criteria, sdg_goal, event_status, pic_name, pic_contact, show_contact, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
);
foreach ($events as $ev) {
    $stmtEv->bind_param(
        'iissssssiissssssssi',
        $ev[0], $ev[1], $ev[2], $ev[3], $ev[4], $ev[5], $ev[6],
        $ev[7], $ev[8], $ev[9], $ev[10], $ev[11], $ev[12], $ev[13],
        $ev[14], $ev[15], $ev[16], $ev[17], $ev[18]
    );
    $stmtEv->execute();
}
$stmtEv->close();

// Event Categories & Audiences
$evCats = [
    [1, 1], [1, 2], [1, 4],
    [2, 6], [2, 1],
    [3, 2], [3, 4],
    [4, 3], [4, 2],
    [5, 5], [5, 4], [5, 6],
    [6, 8], [6, 5],
];
foreach ($evCats as [$eId, $cId]) {
    db_exec('INSERT INTO event_event_category (event_id, category_id) VALUES (?, ?)', 'ii', [$eId, $cId]);
}
$evAuds = [
    [1, 1], [1, 2], [1, 3],
    [2, 1], [2, 2],
    [3, 1], [3, 6],
    [4, 1], [4, 2], [4, 6],
    [5, 6], [5, 4], [5, 3],
    [6, 1], [6, 4],
];
foreach ($evAuds as [$eId, $aId]) {
    db_exec('INSERT INTO event_target_audience (event_id, audience_id) VALUES (?, ?)', 'ii', [$eId, $aId]);
}

// 5. Generate real Sample PDFs for seeded proposals
$pdfDir = UPLOAD_PROPOSALS_DIR;
if (!is_dir($pdfDir)) {
    mkdir($pdfDir, 0775, true);
}

$proposalsData = [
    [
        'id' => 1,
        'event_id' => 1,
        'company_id' => 5, // Verdant Labs
        'amount' => 30000000,
        'msg' => 'Halo tim Verdant Labs, kami mengajukan kolaborasi paket Gold untuk Nusantara Creative & Green Economy Summit 2027 yang sangat selaras dengan fokus sustainability Anda.',
        'status' => 'NEW',
        'file' => 'proposal-nusantara-summit-verdant.pdf',
        'orig_name' => 'Proposal_Nusantara_Green_Summit_2027.pdf',
        'sent_at' => '2026-12-05 10:15:00',
        'opened_at' => null,
        'responded_at' => null,
        'reason_id' => null,
        'note' => null,
        'pdf_title' => 'Nusantara Creative & Green Economy Summit 2027',
        'eo_name' => 'Northstar Collective',
        'location' => 'Jakarta',
        'funding_str' => 'IDR 30.000.000 (Gold Partner)',
    ],
    [
        'id' => 2,
        'event_id' => 2,
        'company_id' => 5, // Verdant Labs
        'amount' => 25000000,
        'msg' => 'Kami mengundang Verdant Labs sebagai Sponsor Utama Booth Rekrutmen pada Campus Startup & Career Expo Jakarta 2027.',
        'status' => 'ACCEPTED',
        'file' => 'proposal-career-expo-verdant.pdf',
        'orig_name' => 'Proposal_Campus_Career_Expo_2027.pdf',
        'sent_at' => '2026-11-18 09:00:00',
        'opened_at' => '2026-11-19 14:20:00',
        'responded_at' => '2026-11-21 11:10:00',
        'reason_id' => 1,
        'note' => 'Sangat relevan dengan program perekrutan talenta hijau & CSR kampus Verdant Labs.',
        'pdf_title' => 'Campus Startup & Career Expo Jakarta 2027',
        'eo_name' => 'Northstar Collective',
        'location' => 'Jakarta',
        'funding_str' => 'IDR 25.000.000 (Main Booth Partner)',
    ],
    [
        'id' => 3,
        'event_id' => 5,
        'company_id' => 5, // Verdant Labs
        'amount' => 18000000,
        'msg' => 'Penawaran kemitraan festival UMKM ramah lingkungan di Semarang dengan eksposur 1.500 pengunjung.',
        'status' => 'IN_REVIEW',
        'file' => 'proposal-semarang-umkm-verdant.pdf',
        'orig_name' => 'Proposal_Semarang_UMKM_Festival.pdf',
        'sent_at' => '2026-10-25 08:30:00',
        'opened_at' => '2026-10-26 10:00:00', // > 30 days ago -> triggers v_reminder_candidates!
        'responded_at' => null,
        'reason_id' => null,
        'note' => null,
        'pdf_title' => 'Semarang UMKM Digital & Partnership Festival',
        'eo_name' => 'Civic Makers Semarang',
        'location' => 'Semarang',
        'funding_str' => 'IDR 18.000.000 (Festival Partner)',
    ],
    [
        'id' => 4,
        'event_id' => 4,
        'company_id' => 7, // Orbit Digital
        'amount' => 40000000,
        'msg' => 'Mengajak Orbit Digital menjadi Track Partner dan penyedia kredit cloud untuk 400 peserta Bandung AI & Civic Hackathon 2027.',
        'status' => 'ACCEPTED',
        'file' => 'proposal-bandung-hackathon-orbit.pdf',
        'orig_name' => 'Proposal_Bandung_AI_Hackathon_2027.pdf',
        'sent_at' => '2026-11-22 13:00:00',
        'opened_at' => '2026-11-23 09:45:00',
        'responded_at' => '2026-11-25 16:30:00',
        'reason_id' => 2,
        'note' => 'Target audiens developer & mahasiswa sesuai dengan program Orbit Developer Relations.',
        'pdf_title' => 'Bandung AI & Civic Hackathon 2027',
        'eo_name' => 'PixelForge Community',
        'location' => 'Bandung',
        'funding_str' => 'IDR 40.000.000 (AI Track Partner)',
    ],
    [
        'id' => 5,
        'event_id' => 1,
        'company_id' => 6, // Aurora Creative Group
        'amount' => 35000000,
        'msg' => 'Penawaran co-branding stage lifestyle & sustainability untuk Aurora Creative Group.',
        'status' => 'REJECTED',
        'file' => 'proposal-nusantara-aurora.pdf',
        'orig_name' => 'Proposal_Nusantara_Aurora.pdf',
        'sent_at' => '2026-11-10 11:00:00',
        'opened_at' => '2026-11-11 15:00:00',
        'responded_at' => '2026-11-13 10:05:00',
        'reason_id' => 9, // Timing not suitable
        'note' => 'Jadwal Q1 berbenturan dengan agenda aktivasi festival tahunan Aurora Creative Group.',
        'pdf_title' => 'Nusantara Creative & Green Economy Summit 2027',
        'eo_name' => 'Northstar Collective',
        'location' => 'Jakarta',
        'funding_str' => 'IDR 35.000.000 (Co-Branding Stage)',
    ],
];

$stmtProp = $conn->prepare(
    'INSERT INTO proposal (proposal_id, event_id, company_id, requested_amount, proposal_message, status, document_ref, document_name, sent_at, opened_at, responded_at, response_reason_id, response_note)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($proposalsData as $p) {
    generate_sample_pdf($pdfDir . '/' . $p['file'], $p['pdf_title'], $p['eo_name'], $p['location'], $p['funding_str']);
    $stmtProp->bind_param(
        'iiiisssssssis',
        $p['id'], $p['event_id'], $p['company_id'], $p['amount'], $p['msg'],
        $p['status'], $p['file'], $p['orig_name'], $p['sent_at'], $p['opened_at'],
        $p['responded_at'], $p['reason_id'], $p['note']
    );
    $stmtProp->execute();
}
$stmtProp->close();

// Also generate a ready-to-download blank/sample PDF for EO testing upload
generate_sample_pdf($pdfDir . '/sample-proposal-sponsort.pdf', 'Sample Event Sponsorship Deck 2027', 'Event Organizer Demo', 'Jakarta', 'IDR 25.000.000');

// 6. Conversations & Encrypted Messages
// Conv 1: INTEREST (Verdant Labs interested in Event 1 from Northstar) -> OPEN
// Conv 2: PROPOSAL 2 (Campus Career Expo - Verdant Labs) -> OPEN (ACCEPTED)
// Conv 3: PROPOSAL 3 (Semarang UMKM - Verdant Labs) -> OPEN (IN_REVIEW)
// Conv 4: PROPOSAL 4 (Bandung AI Hackathon - Orbit Digital) -> OPEN (ACCEPTED)
// Conv 5: PROPOSAL 5 (Nusantara - Aurora Creative) -> CLOSED (REJECTED)
$convs = [
    [1, 1, 5, 'INTEREST', null, 'OPEN',   '2026-12-01 10:00:00', null],
    [2, 2, 5, 'PROPOSAL', 2,    'OPEN',   '2026-11-19 14:20:00', null],
    [3, 5, 5, 'PROPOSAL', 3,    'OPEN',   '2026-10-26 10:00:00', null],
    [4, 4, 7, 'PROPOSAL', 4,    'OPEN',   '2026-11-23 09:45:00', null],
    [5, 1, 6, 'PROPOSAL', 5,    'CLOSED', '2026-11-11 15:00:00', '2026-11-13 10:05:00'],
];
$stmtConv = $conn->prepare(
    'INSERT INTO conversation (conversation_id, event_id, company_id, source, proposal_id, state, created_at, closed_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($convs as $cv) {
    $stmtConv->bind_param('iiisisss', $cv[0], $cv[1], $cv[2], $cv[3], $cv[4], $cv[5], $cv[6], $cv[7]);
    $stmtConv->execute();
}
$stmtConv->close();

$rawMessages = [
    [1, 5, 'Halo Northstar Collective! Kami dari Verdant Labs tertarik dengan Nusantara Creative & Green Economy Summit 2027. Boleh diskusikan detail paket aktivasi booth ramah lingkungan?', '2026-12-01 10:01:00'],
    [1, 2, 'Halo tim Verdant Labs! Terima kasih atas ketertarikannya. Kami baru saja mengirimkan proposal resmi paket Gold agar detail eksposur & audiens dapat ditinjau lebih lengkap.', '2026-12-05 10:20:00'],
    [2, 5, 'Proposal Campus Startup & Career Expo sudah kami terima dan setujui sebagai langkah diskusi lanjut. Mari jadwalkan sinkronisasi teknis booth rekrutmen.', '2026-11-21 11:15:00'],
    [2, 2, 'Siap, terima kasih Verdant Labs! Kami juga menunggu konfirmasi tampilan logo Northstar di section Partner Kami apabila berkenan.', '2026-11-21 13:05:00'],
    [3, 5, 'Tim Civic Makers, proposal Semarang UMKM Festival sedang kami review bersama tim CSR Q1.', '2026-10-26 10:30:00'],
    [4, 7, 'Halo PixelForge! Orbit Digital menyetujui proposal Bandung AI & Civic Hackathon. Mari bahas pembagian track mentor dan cloud voucher.', '2026-11-25 16:40:00'],
    [5, 6, 'Terima kasih atas penawarannya, namun timeline Q1 kami sudah penuh.', '2026-11-13 10:04:00'],
];
$stmtMsg = $conn->prepare('INSERT INTO message (conversation_id, sender_id, body, sent_at) VALUES (?, ?, ?, ?)');
foreach ($rawMessages as $m) {
    $encBody = encrypt_chat_body($m[2], $m[0]);
    $stmtMsg->bind_param('iiss', $m[0], $m[1], $encBody, $m[3]);
    $stmtMsg->execute();
}
$stmtMsg->close();

// 7. Partner Kami Approvals (for ACCEPTED proposals 2 and 4)
// Proposal 2 (Northstar <-> Verdant Labs): APPROVED so Partner Kami shows immediately on Verdant profile!
// Proposal 4 (PixelForge <-> Orbit Digital): APPROVED
// Let's also create a PENDING approval on an extra accepted proposal or keep Proposal 2 PENDING?
// Better: Add Proposal 6 (EcoYouth Packaging -> Verdant Labs ACCEPTED) with PENDING Partner Kami approval so Northstar Collective can test approving it live!
generate_sample_pdf($pdfDir . '/proposal-ecoyouth-verdant.pdf', 'EcoYouth Packaging & Circular Workshop', 'Northstar Collective', 'Bandung', 'IDR 25.000.000 (Single Sponsor)');
db_exec(
    'INSERT INTO proposal (proposal_id, event_id, company_id, requested_amount, proposal_message, status, document_ref, document_name, sent_at, opened_at, responded_at, response_reason_id, response_note)
     VALUES (6, 3, 5, 25000000, ?, "ACCEPTED", "proposal-ecoyouth-verdant.pdf", "Proposal_EcoYouth_Circular_Workshop.pdf", "2026-11-28 09:00:00", "2026-11-28 11:00:00", "2026-11-30 15:00:00", 4, ?)',
    'ss',
    [
        'Penawaran Title Sponsor tunggal untuk EcoYouth Packaging & Circular Workshop di Bandung.',
        'Selaras dengan visi ekonomi sirkular Verdant Labs.'
    ]
);
db_exec(
    'INSERT INTO conversation (conversation_id, event_id, company_id, source, proposal_id, state, created_at)
     VALUES (6, 3, 5, "PROPOSAL", 6, "OPEN", "2026-11-28 11:00:00")'
);
$enc6 = encrypt_chat_body('Proposal EcoYouth Workshop disetujui! Silakan setujui izin Partner Kami jika logo Northstar ingin ditampilkan.', 6);
db_exec('INSERT INTO message (conversation_id, sender_id, body, sent_at) VALUES (6, 5, ?, "2026-11-30 15:05:00")', 's', [$enc6]);

// Partner Display Approvals
db_exec('INSERT INTO partner_display_approval (proposal_id, status, requested_at, decided_at) VALUES (2, "APPROVED", "2026-11-21 11:10:00", "2026-11-21 14:00:00")');
db_exec('INSERT INTO partner_display_approval (proposal_id, status, requested_at, decided_at) VALUES (4, "APPROVED", "2026-11-25 16:30:00", "2026-11-26 09:00:00")');
db_exec('INSERT INTO partner_display_approval (proposal_id, status, requested_at, decided_at) VALUES (6, "PENDING", "2026-11-30 15:00:00", NULL)');

// 8. Private Saved Events & Saved Companies
db_exec('INSERT INTO saved_event (company_id, event_id, saved_at) VALUES (5, 1, "2026-12-01 09:50:00"), (5, 4, "2026-12-02 14:00:00"), (7, 2, "2026-12-03 11:00:00")');
db_exec('INSERT INTO saved_company (eo_id, company_id, saved_at) VALUES (2, 5, "2026-11-15 10:00:00"), (2, 7, "2026-11-20 11:00:00"), (3, 7, "2026-11-21 08:00:00")');

// 9. Notifications (strictly honoring XOR arc: conversation_id XOR proposal_id)
$notifs = [
    [2, 'INTEREST_RECEIVED',        1,    null, 'Verdant Labs menyatakan tertarik pada Nusantara Creative & Green Economy Summit 2027.', 0],
    [5, 'PROPOSAL_RECEIVED',        null, 1,    'Northstar Collective mengirimkan proposal untuk Nusantara Creative & Green Economy Summit 2027.', 0],
    [2, 'PROPOSAL_RESPONDED',       null, 2,    'Verdant Labs menyetujui (ACCEPTED) proposal Campus Startup & Career Expo Jakarta 2027.', 1],
    [2, 'PARTNER_APPROVAL_REQUEST', null, 6,    'Verdant Labs mengundang Northstar Collective tampil di section Partner Kami (EcoYouth Workshop).', 0],
    [2, 'PROPOSAL_RESPONDED',       null, 5,    'Aurora Creative Group menolak proposal Nusantara Creative & Green Economy Summit 2027.', 0],
    [3, 'PROPOSAL_RESPONDED',       null, 4,    'Orbit Digital menyetujui (ACCEPTED) proposal Bandung AI & Civic Hackathon 2027.', 0],
];
$stmtNotif = $conn->prepare(
    'INSERT INTO notification (recipient_id, type, conversation_id, proposal_id, message_text, is_read, created_at)
     VALUES (?, ?, ?, ?, ?, ?, NOW())'
);
foreach ($notifs as $n) {
    $stmtNotif->bind_param('isiisi', $n[0], $n[1], $n[2], $n[3], $n[4], $n[5]);
    $stmtNotif->execute();
}
$stmtNotif->close();

echo "SponSort seed completed successfully.\n";
