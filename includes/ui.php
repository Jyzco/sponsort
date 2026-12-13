<?php
// Komponen UI bersama: ikon SVG inline, logo, avatar, badge status, dan resolusi foto entitas.

const UI_ICONS = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/>',
    'send' => '<path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/>',
    'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
    'message' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    'bookmark' => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/>',
    'bookmark-check' => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2Z"/><path d="m9 10 2 2 4-4"/>',
    'bell' => '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
    'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
    'log-out' => '<path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>',
    'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
    'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
    'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
    'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
    'building' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
    'map-pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
    'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
    'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
    'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
    'shield-check' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
    'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
    'menu' => '<path d="M4 12h16"/><path d="M4 6h16"/><path d="M4 18h16"/>',
    'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
    'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
    'pencil' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
    'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    'printer' => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
    'leaf' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'home' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
    'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
    'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h11"/>',
    'repeat' => '<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
    'sliders' => '<path d="M21 4h-7"/><path d="M10 4H3"/><path d="M21 12h-9"/><path d="M8 12H3"/><path d="M21 20h-5"/><path d="M12 20H3"/><path d="M14 2v4"/><path d="M8 10v4"/><path d="M16 18v4"/>',
    'at' => '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>',
    'infinity' => '<path d="M6 16c5 0 7-8 12-8a4 4 0 0 1 0 8c-5 0-7-8-12-8a4 4 0 1 0 0 8"/>',
];

// Render ikon SVG inline berdasarkan kunci pada UI_ICONS.
function icon(string $name, int $size = 20, string $class = '', string $label = ''): string
{
    $paths = UI_ICONS[$name] ?? UI_ICONS['info'];
    $a11y = $label !== '' ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true" focusable="false"';
    $cls = trim('icon ' . $class);
    return '<svg class="' . e($cls) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" ' . $a11y . '>' . $paths . '</svg>';
}

function brand_logo(string $href = 'index.php', string $extraClass = ''): string
{
    return '<a href="' . e($href) . '" class="brand ' . e($extraClass) . '" aria-label="SponSort, ke halaman utama">'
        . '<span class="brand-mark">' . icon('infinity', 18) . '</span><span class="brand-word">SponSort</span></a>';
}

function slugify_name(string $name): string
{
    $s = strtolower(trim($name));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-');
}

const ENTITY_IMAGE_ALIASES = [
    // Nama di database yang berbeda dari nama file gambar.
    // EO lain (Northstar Collective, PixelForge Community, Civic Makers Semarang, dll.)
    // langsung dicari di people/<slug>.webp.
    'aurora-creative-group' => 'logo/aurora-living.webp',
];

function entity_image_url(?string $name, ?string $logoRef = null): ?string
{
    if ($logoRef) {
        $file = basename($logoRef);
        if (is_file(UPLOAD_LOGOS_DIR . '/' . $file)) {
            return 'file.php?type=logo&file=' . rawurlencode($file);
        }
    }
    $slug = slugify_name((string)$name);
    if ($slug === '') {
        return null;
    }
    if (isset(ENTITY_IMAGE_ALIASES[$slug])) {
        return 'assets/asset-image/' . ENTITY_IMAGE_ALIASES[$slug];
    }
    foreach (['logo', 'people'] as $dir) {
        $rel = 'assets/asset-image/' . $dir . '/' . $slug . '.webp';
        if (is_file(__DIR__ . '/../' . $rel)) {
            return $rel;
        }
    }
    return null;
}

function entity_avatar(?string $name, ?string $logoRef = null, string $size = '', string $color = ''): string
{
    $name = (string)$name;
    $url = entity_image_url($name, $logoRef);
    $cls = 'avatar' . ($size !== '' ? ' avatar-' . $size : '') . ($color !== '' ? ' avatar-' . $color : '');
    $ini = '<span class="avatar-initials">' . e(initials($name !== '' ? $name : '?')) . '</span>';
    if ($url === null) {
        return '<span class="' . e($cls) . '" aria-hidden="true">' . $ini . '</span>';
    }
    return '<span class="' . e($cls) . ' has-img" aria-hidden="true">' . $ini
        . '<img src="' . e($url) . '" alt="" loading="lazy" onerror="this.remove()" /></span>';
}

function status_badge(string $status): string
{
    $map = [
        'NEW' => ['new', 'Baru'],
        'IN_REVIEW' => ['review', 'Ditinjau'],
        'ACCEPTED' => ['accepted', 'Diterima'],
        'REJECTED' => ['rejected', 'Ditolak'],
        'PENDING' => ['review', 'Menunggu'],
        'APPROVED' => ['accepted', 'Disetujui'],
        'VERIFIED' => ['accepted', 'Terverifikasi'],
        'PUBLISHED' => ['accepted', 'Dipublikasikan'],
        'DRAFT' => ['muted', 'Draf'],
        'CLOSED' => ['muted', 'Selesai'],
        'OPEN' => ['new', 'Terbuka'],
    ];
    [$cls, $label] = $map[$status] ?? ['muted', ucfirst(strtolower(str_replace('_', ' ', $status)))];
    return '<span class="badge badge-' . $cls . '"><span class="badge-dot" aria-hidden="true"></span>' . e($label) . '</span>';
}

function status_bar(string $status, string $text = ''): string
{
    $map = [
        'NEW' => ['new', 'Baru · Belum dibuka Company'],
        'IN_REVIEW' => ['review', 'Ditinjau · Company sedang menilai proposal'],
        'ACCEPTED' => ['accepted', 'Diterima · Lanjutkan di Diskusi'],
        'REJECTED' => ['rejected', 'Ditolak'],
    ];
    [$cls, $label] = $map[$status] ?? ['muted', $status];
    return '<div class="status-bar status-bar-' . $cls . '" role="status">' . e($text !== '' ? $text : $label) . '</div>';
}

function date_stack(?string $date): string
{
    if (!$date) {
        return '<span class="date-stack"><b>–</b><span></span></span>';
    }
    $ts = strtotime($date);
    $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return '<span class="date-stack"><b>' . date('j', $ts) . '</b><span>' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts) . '</span></span>';
}

const PHOTO_ALIASES = [
    'aurora-creative-group' => 'aurora-living',
];

const SEED_EVENT_PHOTOS = [
    'nusantara-creative-green-economy-summit-2027' => 'nusantara-creative-summit-2027',
    'campus-startup-career-expo-jakarta-2027' => 'campus-career-expo-2027',
    'ecoyouth-packaging-circular-workshop' => 'ecoyouth-workshop',
    'bandung-ai-civic-hackathon-2027' => 'loka-hack-2027',
    'semarang-umkm-digital-partnership-festival' => 'kelas-ide-kreatif-2027',
    'zero-waste-campus-music-art-showcase' => 'nada-kampus-2027',
];

function photo_slug(?string $name): string
{
    $slug = slugify_name((string)$name);
    return PHOTO_ALIASES[$slug] ?? $slug;
}

function photo_url(string $slug): ?string
{
    if ($slug === '') {
        return null;
    }
    $rel = 'assets/asset-image/photo/' . $slug . '.webp';
    return is_file(__DIR__ . '/../' . $rel) ? $rel : null;
}

/** Foto utama entitas (Event, Company, atau sampul EO), atau null. */
function entity_photo_url(?string $name): ?string
{
    return photo_url(photo_slug($name));
}

/** Sampai 3 foto galeri "Kegiatan kami" (<slug>-galeri-1..3). */
function entity_gallery_urls(?string $name): array
{
    $slug = photo_slug($name);
    $out = [];
    for ($i = 1; $i <= 3; $i++) {
        $url = photo_url($slug . '-galeri-' . $i);
        if ($url) {
            $out[] = $url;
        }
    }
    return $out;
}

/** URL foto Event yang diunggah EO. */
function event_cover_upload_url(?string $ref): ?string
{
    $ref = basename((string)$ref);
    if ($ref === '' || !is_file(UPLOAD_EVENT_COVERS_DIR . '/' . $ref)) {
        return null;
    }
    return 'file.php?type=event_cover&file=' . rawurlencode($ref);
}


function event_photo_url(array $ev): ?string
{
    $uploaded = event_cover_upload_url($ev['cover_ref'] ?? null);
    if ($uploaded) {
        return $uploaded;
    }
    $slug = slugify_name((string)($ev['name'] ?? $ev['event_name'] ?? ''));
    return isset(SEED_EVENT_PHOTOS[$slug]) ? photo_url(SEED_EVENT_PHOTOS[$slug]) : null;
}


function event_thumb(string $size = '', array|string|null $subject = null, string $fallbackIcon = 'calendar'): string
{
    $cls = 'thumb' . ($size !== '' ? ' thumb-' . $size : '');
    $url = is_array($subject) ? event_photo_url($subject) : ($subject !== null ? entity_photo_url($subject) : null);
    if ($url) {
        return '<span class="' . $cls . ' has-photo" aria-hidden="true"><img src="' . e($url) . '" alt="" loading="lazy" decoding="async"></span>';
    }
    return '<span class="' . $cls . '" aria-hidden="true">' . icon($fallbackIcon, 22) . '</span>';
}
